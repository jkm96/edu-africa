<?php

namespace Tests\Feature;

use App\Mail\ConfirmSubmission;
use App\Models\Institution;
use App\Models\Location;
use App\Models\Program;
use App\Models\Submission;
use App\Utils\Enums\AdminRole;
use App\Utils\Enums\SubmissionStatus;
use App\Utils\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function body(string $name = 'Example University', array $overrides = []): array
    {
        return array_replace_recursive([
            'kind' => 'create',
            'accept_licence' => true,
            'source_url' => 'https://regulator.example.org/list',
            'data' => [
                'name' => $name,
                'type' => 'university',
                'ownership_type' => 'public',
                'location' => ['country' => 'KE', 'city' => 'Nairobi'],
                'programs' => [['name' => 'BSc Physics', 'level' => 'degree']],
            ],
        ], $overrides);
    }

    private function submitAs(UserRole|AdminRole $role, array $body): Submission
    {
        $this->actingAsRole($role);
        $reference = $this->postJson('/api/v1/submissions', $body)->assertStatus(202)->json('data.reference');

        return Submission::where('reference', $reference)->sole();
    }

    private function csv(string ...$rows): UploadedFile
    {
        $header = 'name,type,ownership_type,location.country,location.city,source_url';

        return UploadedFile::fake()->createWithContent('import.csv', implode("\n", [$header, ...$rows]));
    }

    public function test_the_confirmation_link_is_logged_only_in_local_development(): void
    {
        Mail::fake();
        Log::spy();
        $this->postJson('/api/v1/submissions', $this->body() + ['email' => 'a@example.org'])->assertStatus(202);
        Log::shouldNotHaveReceived('info');

        $this->app['env'] = 'local';
        $this->postJson('/api/v1/submissions', $this->body('Other College') + ['email' => 'a@example.org'])->assertStatus(202);
        $this->app['env'] = 'testing';

        Log::shouldHaveReceived('info')->once()->withArgs(function (string $message) {
            $this->get(substr($message, (int) strpos($message, 'http')))->assertOk()->assertSee('Confirm');

            return true;
        });
    }

    public function test_an_anonymous_submission_waits_for_confirmation_and_then_review(): void
    {
        Mail::fake();

        $reference = $this->postJson('/api/v1/submissions', $this->body() + ['email' => 'Someone@example.org'])
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'unverified')
            ->json('data.reference');

        Mail::assertQueued(ConfirmSubmission::class, 'someone@example.org');
        $submission = Submission::where('reference', $reference)->sole();
        $url = URL::temporarySignedRoute('submissions.confirm', now()->addHour(), ['submission' => $reference], absolute: false);

        // Opening the link is not enough, and it cannot be forged.
        $this->get($url)->assertOk()->assertSee('Confirm')->assertSee('CC BY 4.0');
        $this->assertSame(SubmissionStatus::UNVERIFIED, $submission->refresh()->status);
        $this->post("/submissions/{$reference}/confirm")->assertForbidden();

        $this->post($url)->assertOk()->assertSee('Your reference:')->assertSee($reference);
        $this->assertSame(SubmissionStatus::PENDING, $submission->refresh()->status);
        $this->assertNotNull($submission->checked_at);

        $this->assertDatabaseCount('institutions', 0);
        $this->assertDatabaseCount('programs', 0);
        $this->assertDatabaseCount('locations', 0);
        $this->getJson("/api/v1/submissions/{$reference}")
            ->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertDontSee('someone@example.org')
            ->assertDontSee('Example University');
    }

    public function test_the_confirmation_mail_contains_a_working_link_and_no_submitted_text(): void
    {
        Mail::fake();
        $this->postJson('/api/v1/submissions', $this->body('Buy pills') + ['email' => 'a@example.org'])->assertStatus(202);

        $mail = new ConfirmSubmission(Submission::sole());
        $mail->assertSeeInText('/confirm?expires=');
        $mail->assertSeeInText('Your reference is '.Submission::sole()->reference);
        $mail->assertSeeInText(route('contribute.track', ['reference' => Submission::sole()->reference]));
        $mail->assertDontSeeInText('Buy pills');
        preg_match('~https?://\S+~', $mail->render(), $match);
        $this->get($match[0])->assertOk();
    }

    public function test_the_confirmation_link_works_on_any_host_but_cannot_be_changed(): void
    {
        Mail::fake();
        $this->postJson('/api/v1/submissions', $this->body() + ['email' => 'a@example.org'])->assertStatus(202);
        $submission = Submission::sole();
        $other = $this->postJson('/api/v1/submissions', $this->body('Other College') + ['email' => 'b@example.org'])->json('data.reference');

        // The queue worker signs with APP_URL, which may not be the address in the browser.
        $link = (new ConfirmSubmission($submission))->url();
        $this->assertStringStartsWith(config('app.url').'/submissions/', $link);
        $url = str_replace(config('app.url'), 'http://127.0.0.1:8005', $link);

        $this->get(str_replace($submission->reference, $other, $url))->assertForbidden()
            ->assertSee('This link does not work')
            ->assertSee('href="'.route('contribute.home').'"', false)
            ->assertDontSee('Invalid signature');
        $this->get((string) preg_replace('/expires=\d+/', 'expires=9999999999', $url))->assertForbidden();

        $this->get($url)->assertOk();
        $this->post($url)->assertOk();
        $this->assertSame(SubmissionStatus::PENDING, $submission->refresh()->status);

        $this->travel(49)->hours();
        $this->get($url)->assertForbidden();
    }

    public function test_anonymous_submissions_need_an_email_and_valid_data(): void
    {
        $this->postJson('/api/v1/submissions', $this->body('X', ['data' => ['type' => 'nonsense']]))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['email', 'data.type']]);

        $programs = array_map(fn ($i) => ['name' => "P{$i}", 'level' => 'degree'], range(1, 51));
        $this->postJson('/api/v1/submissions', $this->body('X', ['data' => ['programs' => $programs]]))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['data.programs']]);
    }

    public function test_the_submission_limit_counts_only_accepted_submissions(): void
    {
        Mail::fake();

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/v1/submissions', [])->assertStatus(422);
        }

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/submissions', $this->body("School {$i}") + ['email' => "p{$i}@example.org"])->assertStatus(202);
        }

        $this->postJson('/api/v1/submissions', $this->body('School 6') + ['email' => 'p6@example.org'])->assertTooManyRequests();
    }

    public function test_a_moderator_approves_once(): void
    {
        $submission = $this->submitAs(UserRole::CONTRIBUTOR, $this->body());
        $url = "/api/v1/admin/submissions/{$submission->reference}/approve";

        $this->postJson($url)->assertForbidden();

        $moderator = $this->actingAsRole(AdminRole::MODERATOR);
        $this->postJson($url)->assertOk()->assertJsonPath('data.status', 'approved');
        $this->postJson($url)->assertStatus(409)->assertJsonPath('message', 'Submission is approved, not pending');

        $this->assertDatabaseCount('institutions', 1);
        $institution = Institution::with('programs', 'location')->sole();
        $this->assertSame('BSc Physics', $institution->programs->sole()->name);
        $this->assertSame('Nairobi', $institution->location->city);
        $this->assertDatabaseHas('revisions', [
            'revisionable_id' => $institution->id,
            'submission_id' => $submission->id,
            'admin_id' => $moderator->id,
        ]);
    }

    public function test_approval_reuses_a_matching_location(): void
    {
        Location::factory()->create([
            'country' => 'KE', 'region' => null, 'city' => 'Nairobi', 'postal_code' => null, 'latitude' => null, 'longitude' => null,
        ]);
        $submission = $this->submitAs(UserRole::CONTRIBUTOR, $this->body());
        $this->actingAsRole(AdminRole::MODERATOR);

        $this->postJson("/api/v1/admin/submissions/{$submission->reference}/approve")->assertOk();
        $this->assertDatabaseCount('locations', 1);
    }

    public function test_a_correction_is_applied_and_reverted(): void
    {
        $institution = Institution::factory()->create(['phone' => '111', 'website_url' => null]);
        $submission = $this->submitAs(UserRole::CONTRIBUTOR, [
            'kind' => 'update', 'accept_licence' => true,
            'institution' => $institution->slug,
            'source_url' => 'https://example.org',
            'data' => ['phone' => '222', 'location' => ['country' => 'GH']],
        ]);
        $oldLocation = $institution->location_id;
        $this->assertSame('111', $institution->refresh()->phone);

        $this->actingAsRole(AdminRole::MODERATOR);
        $this->postJson("/api/v1/admin/submissions/{$submission->reference}/approve")->assertOk();
        $this->assertSame('222', $institution->refresh()->phone);
        $this->assertSame('GH', $institution->location->country);

        $this->postJson("/api/v1/admin/submissions/{$submission->reference}/revert")->assertOk();
        $this->assertSame('111', $institution->refresh()->phone);
        $this->assertSame($oldLocation, $institution->location_id);
    }

    public function test_a_revert_does_not_overwrite_later_changes(): void
    {
        $submission = $this->submitAs(UserRole::CONTRIBUTOR, $this->body());
        $this->actingAsRole(AdminRole::MODERATOR);
        $url = "/api/v1/admin/submissions/{$submission->reference}";
        $this->postJson("{$url}/approve")->assertOk();
        $this->patchJson('/api/v1/institutions/'.Institution::sole()->id, ['phone' => '333'])->assertOk();

        $this->postJson("{$url}/revert")->assertStatus(409);
        $this->assertDatabaseCount('institutions', 1);
    }

    public function test_an_update_without_known_fields_is_refused(): void
    {
        $this->actingAsRole(UserRole::CONTRIBUTOR);
        $institution = Institution::factory()->create();

        $this->postJson('/api/v1/submissions', [
            'kind' => 'update', 'accept_licence' => true, 'institution' => $institution->slug, 'data' => ['id' => 7, 'slug' => 'taken'],
        ])->assertStatus(422);
        $this->postJson('/api/v1/submissions', [
            'kind' => 'update', 'accept_licence' => true, 'institution' => 'missing', 'data' => ['phone' => '1'],
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['institution']]);
    }

    public function test_checks_flag_what_needs_attention(): void
    {
        Institution::factory()->create([
            'name' => 'The University of Example', 'website_url' => 'https://www.known.example/',
            'location_id' => Location::factory()->create(['country' => 'KE'])->id,
        ]);

        $flags = fn (array $body) => $this->submitAs(UserRole::CONTRIBUTOR, $body)->flags;

        $this->assertNull($flags($this->body('Fresh College')));
        $this->assertSame(['possible_duplicate'], $flags($this->body('Example University')));
        $this->assertSame(['possible_duplicate'], $flags($this->body('Fresh  college')));
        $this->assertSame(['possible_duplicate'], $flags($this->body('Other', ['data' => ['website_url' => 'http://known.example/x']])));
        $this->assertSame(['missing_source'], $flags($this->body('Second College', ['source_url' => null])));
        $this->assertSame(['suspicious_content'], $flags($this->body('Third College <b>')));
        $this->assertSame(['accreditation_change'], $flags([
            'kind' => 'update', 'accept_licence' => true, 'institution' => (string) Institution::first()->id, 'source_url' => 'https://example.org',
            'data' => ['accreditation_status' => 'accredited'],
        ]));
    }

    public function test_clean_partner_entries_are_published_but_edits_and_flagged_ones_wait(): void
    {
        $clean = $this->submitAs(UserRole::PARTNER, $this->body());
        $flagged = $this->submitAs(UserRole::PARTNER, $this->body('No Source College', ['source_url' => null]));
        $edit = $this->submitAs(UserRole::PARTNER, [
            'kind' => 'update', 'accept_licence' => true, 'institution' => Institution::sole()->slug, 'source_url' => 'https://example.org', 'data' => ['phone' => '1'],
        ]);

        $this->assertSame(SubmissionStatus::APPROVED, $clean->status);
        $this->assertSame(SubmissionStatus::PENDING, $flagged->status);
        $this->assertSame(SubmissionStatus::PENDING, $edit->status);
    }

    public function test_bulk_review_reports_each_item(): void
    {
        $good = $this->submitAs(UserRole::CONTRIBUTOR, $this->body('Good College'));
        $flagged = $this->submitAs(UserRole::CONTRIBUTOR, $this->body('No Source College', ['source_url' => null]));
        $broken = $this->submitAs(UserRole::CONTRIBUTOR, $this->body('Taken College'));
        $last = $this->submitAs(UserRole::CONTRIBUTOR, $this->body('Last College'));
        Institution::factory()->create(['name' => 'Taken College']);

        $this->actingAsRole(AdminRole::MODERATOR);
        $body = ['action' => 'approve', 'references' => array_column([$good, $flagged, $broken, $last], 'reference')];
        $url = '/api/v1/admin/submissions/bulk-review';

        $this->postJson($url, $body + ['dry_run' => true])
            ->assertOk()
            ->assertJsonPath('data.summary', ['would_approve' => 2, 'skipped' => 1, 'failed' => 1]);
        $this->assertDatabaseCount('institutions', 1);

        $this->postJson($url, $body)
            ->assertOk()
            ->assertJsonPath('data.results.*.outcome', ['approved', 'skipped', 'failed', 'approved']);
        $this->assertDatabaseCount('institutions', 3);

        $this->postJson($url, ['action' => 'approve', 'references' => [$flagged->reference], 'include_flagged' => true])
            ->assertJsonPath('data.summary', ['approved' => 1]);
        $this->postJson($url, ['action' => 'reject', 'references' => [$broken->reference]])->assertStatus(422);
        $this->postJson($url, ['action' => 'reject', 'references' => [$broken->reference], 'reason' => 'Duplicate'])
            ->assertJsonPath('data.summary', ['rejected' => 1]);
        $this->getJson("/api/v1/submissions/{$broken->reference}")->assertJsonPath('data.rejection_reason', 'Duplicate');
    }

    public function test_a_partner_import_is_published_reviewed_and_reverted_as_a_batch(): void
    {
        $this->actingAsRole(UserRole::PARTNER);
        $response = $this->post('/api/v1/submissions/import', ['accept_licence' => '1', 'file' => $this->csv(
            'Alpha College,college,public,KE,Nakuru,https://example.org/a',
            'Beta College,college,public,KE,Eldoret,',
            'Gamma College,nonsense,public,KE,Thika,https://example.org/c',
            'too,few',
        )])->assertStatus(202)
            ->assertJsonPath('data.accepted', 2)
            ->assertJsonPath('data.rejected.0.line', 4)
            ->assertJsonPath('data.rejected.1.line', 5);
        $batch = $response->json('data.batch_id');
        $this->assertSame(['Alpha College'], Institution::pluck('name')->all());

        $this->actingAsRole(AdminRole::MODERATOR);
        $this->postJson('/api/v1/admin/submissions/bulk-review', ['action' => 'approve', 'batch_id' => $batch, 'dry_run' => true])
            ->assertJsonPath('data', ['would_process' => 0, 'would_skip' => 1]);
        $this->postJson('/api/v1/admin/submissions/bulk-review', ['action' => 'approve', 'batch_id' => $batch])->assertStatus(202);
        $this->getJson("/api/v1/admin/submissions/batches/{$batch}")
            ->assertOk()
            ->assertJsonPath('data.counts', ['approved' => 1, 'pending' => 1])
            ->assertJsonPath('data.flagged', 1);

        $this->postJson("/api/v1/admin/submissions/batches/{$batch}/revert")->assertStatus(202);
        $this->assertDatabaseCount('institutions', 0);

        // The names are free again for a corrected import.
        $this->actingAsRole(UserRole::PARTNER);
        $this->post('/api/v1/submissions/import', ['accept_licence' => '1', 'file' => $this->csv(
            'Alpha College,college,public,KE,Nakuru,https://example.org/a',
        )])->assertJsonPath('data.accepted', 1);
        $this->assertDatabaseCount('institutions', 1);
    }

    public function test_a_batch_larger_than_one_chunk_is_finished(): void
    {
        $moderator = $this->actingAsRole(AdminRole::MODERATOR);
        $rows = array_map(fn ($i) => "College Number {$i},college,public,KE,Nakuru,", range(1, 130));
        $batch = $this->post('/api/v1/submissions/import', ['accept_licence' => '1', 'file' => $this->csv(...$rows)])->json('data.batch_id');

        $this->postJson('/api/v1/admin/submissions/bulk-review', [
            'action' => 'reject', 'batch_id' => $batch, 'reason' => 'No sources',
        ])->assertStatus(202);

        $this->assertSame(130, Submission::where('status', 'rejected')->where('reviewed_by', $moderator->id)->count());
    }

    public function test_old_personal_data_is_pruned(): void
    {
        Mail::fake();
        $this->postJson('/api/v1/submissions', $this->body() + ['email' => 'a@example.org'])->assertStatus(202);
        $kept = $this->submitAs(UserRole::CONTRIBUTOR, $this->body('Other College'));
        $this->assertSame(64, strlen($kept->ip_hash));

        $this->travel(31)->days();
        $this->artisan('submissions:prune')->assertSuccessful();

        $this->assertSame([$kept->id], Submission::pluck('id')->all());
        $this->assertNull($kept->refresh()->ip_hash);
    }

    public function test_program_names_stay_unique_inside_a_submission(): void
    {
        $this->actingAsRole(UserRole::CONTRIBUTOR);
        $programs = [['name' => 'BSc Physics', 'level' => 'degree'], ['name' => 'bsc physics', 'level' => 'degree']];

        $this->postJson('/api/v1/submissions', $this->body('X', ['data' => ['programs' => $programs]]))->assertStatus(422);
        $this->assertSame(0, Program::count());
    }
}
