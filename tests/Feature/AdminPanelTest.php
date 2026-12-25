<?php

namespace Tests\Feature;

use App\Livewire\Admin;
use App\Mail\BatchReviewed;
use App\Mail\SubmissionReviewed;
use App\Models\Institution;
use App\Models\Location;
use App\Models\Submission;
use App\Models\Tag;
use App\Models\User;
use App\Services\Submission\SubmissionIntake;
use App\Services\User\UserService;
use App\Utils\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private const COMPONENTS = [
        Admin\Dashboard::class, Admin\Queue::class, Admin\Batches::class,
        Admin\Institutions::class, Admin\Tags::class, Admin\Users::class,
    ];

    private function submit(array $data = [], ?Institution $target = null, ?User $user = null): Submission
    {
        $payload = $target ? $data : $data + [
            'name' => 'Lake University', 'type' => 'university', 'ownership_type' => 'public',
            'location' => ['country' => 'KE', 'city' => 'Kisumu'],
        ];

        return app(SubmissionIntake::class)
            ->submit($payload, $target, 'https://example.org/about', $user ?? $this->userWithRole(UserRole::CONTRIBUTOR), null, '127.0.0.1')
            ->data->refresh();
    }

    private function institution(array $data = []): Institution
    {
        return Institution::create($data + [
            'name' => 'Old Name College', 'type' => 'college', 'ownership_type' => 'public',
            'location_id' => Location::match(['country' => 'KE', 'city' => 'Nairobi'])->id,
        ]);
    }

    public function test_only_staff_with_two_factor_reach_the_panel(): void
    {
        $submission = $this->submit();
        $institution = $this->institution();
        $pages = ['/admin', '/admin/submissions', "/admin/submissions/$submission->reference", '/admin/batches',
            '/admin/institutions', "/admin/institutions/$institution->id", '/admin/tags', '/admin/users'];

        foreach ($pages as $page) {
            $this->get($page)->assertRedirect(route('login'));
        }

        foreach ([UserRole::CONTRIBUTOR, UserRole::PARTNER] as $role) {
            $this->signIn($role);
            foreach ($pages as $page) {
                $this->get($page)->assertForbidden();
            }
        }

        $this->signIn(UserRole::ADMIN, twoFactor: false);
        foreach ($pages as $page) {
            $this->get($page)->assertRedirect(route('admin.two-factor'));
        }

        $this->signIn(UserRole::MODERATOR);
        foreach (array_diff($pages, ['/admin/users']) as $page) {
            $this->get($page)->assertOk();
        }
        $this->withSession(['auth.password_confirmed_at' => time()])->get('/admin/users')->assertForbidden();
    }

    public function test_components_refuse_direct_calls(): void
    {
        foreach ([[UserRole::PARTNER, true], [UserRole::ADMIN, false]] as [$role, $twoFactor]) {
            $this->signIn($role, $twoFactor);
            foreach (self::COMPONENTS as $component) {
                Livewire::test($component)->assertForbidden();
            }
        }

        $this->signIn(UserRole::MODERATOR);
        Livewire::test(Admin\Users::class)->assertForbidden();
    }

    public function test_an_action_is_refused_after_access_is_lost(): void
    {
        $submission = $this->submit();
        $user = $this->signIn(UserRole::MODERATOR);
        $page = Livewire::test(Admin\SubmissionPage::class, ['submission' => $submission]);

        $user->role = UserRole::CONTRIBUTOR;
        $user->save();

        $page->call('approve')->assertForbidden();
        $this->assertSame('pending', $submission->refresh()->status->value);
    }

    public function test_users_page_needs_a_fresh_password(): void
    {
        $this->signIn(UserRole::ADMIN);
        $this->get('/admin/users')->assertRedirect(route('password.confirm'));
        $this->withSession(['auth.password_confirmed_at' => time()])->get('/admin/users')->assertOk();
        $this->withSession(['auth.password_confirmed_at' => time() - 1900])->get('/admin/users')->assertRedirect(route('password.confirm'));
    }

    public function test_a_moderator_corrects_approves_and_undoes(): void
    {
        Mail::fake();
        $submission = $this->submit();
        $this->signIn(UserRole::MODERATOR);

        $page = Livewire::test(Admin\SubmissionPage::class, ['submission' => $submission])
            ->call('edit')
            ->assertSet('form.data.name', 'Lake University')
            ->set('form.data.name', '')
            ->call('saveCorrection')
            ->assertHasErrors('form.data.name')
            ->set('form.data.name', 'Lake Victoria University')
            ->call('saveCorrection')
            ->assertHasNoErrors()
            ->assertSet('correcting', false);

        $submission->refresh();
        $this->assertSame('pending', $submission->status->value);
        $this->assertSame('Lake University', $submission->original_payload['name']);
        $this->assertSame('Lake Victoria University', $submission->payload['name']);

        $page->call('approve');
        $this->assertDatabaseHas('institutions', ['name' => 'Lake Victoria University']);
        Mail::assertQueued(SubmissionReviewed::class, 1);

        $page->call('approve');
        $this->assertDatabaseCount('institutions', 1);

        $page->call('undo');
        $this->assertDatabaseCount('institutions', 0);
        $this->assertSame('reverted', $submission->refresh()->status->value);
    }

    public function test_the_submission_page_shows_old_and_new_values_and_escapes_them(): void
    {
        $institution = $this->institution(['phone' => '111']);
        $submission = $this->submit(['phone' => '<b>222</b>'], $institution);
        $this->signIn(UserRole::MODERATOR);

        $this->get("/admin/submissions/$submission->reference")->assertOk()
            ->assertSeeInOrder(['Phone', '111', '<b>222</b>'])->assertDontSee('<b>222</b>', false);
    }

    public function test_possible_duplicates_are_listed(): void
    {
        $this->institution(['name' => 'University of Lake']);
        $submission = $this->submit();
        $this->assertContains('possible_duplicate', $submission->flags);

        $this->signIn(UserRole::MODERATOR);
        $this->get("/admin/submissions/$submission->reference")->assertSee('Possible duplicates')->assertSee('University of Lake');
    }

    public function test_rejecting_needs_a_reason_which_the_submitter_gets(): void
    {
        Mail::fake();
        $submission = $this->submit();
        $this->signIn(UserRole::MODERATOR);

        Livewire::test(Admin\SubmissionPage::class, ['submission' => $submission])
            ->call('reject')->assertHasErrors('reason')
            ->set('reason', 'Closed in 1990')->call('reject')->assertHasNoErrors();

        $this->assertSame('Closed in 1990', $submission->refresh()->rejection_reason);
        Mail::assertQueued(SubmissionReviewed::class, fn ($mail) => $mail->hasTo($submission->user->email)
            && str_contains($mail->render(), 'Closed in 1990'));
    }

    public function test_bulk_review_previews_first_and_leaves_flagged_items(): void
    {
        $clean = $this->submit();
        $flagged = $this->submit(['name' => 'See www.spam.test']);
        $this->signIn(UserRole::MODERATOR);

        $queue = Livewire::test(Admin\Queue::class)
            ->assertSeeInOrder(['Lake University', 'See www.spam.test'])
            ->set('selected', [$clean->reference, $flagged->reference])
            ->call('start', 'approve')
            ->call('preview')
            ->assertSet('result.summary', ['would_approve' => 1, 'skipped' => 1]);
        $this->assertDatabaseCount('institutions', 0);

        $queue->call('confirm')->assertSet('finished', true);
        $this->assertDatabaseCount('institutions', 1);
        $this->assertSame('pending', $flagged->refresh()->status->value);

        $queue->set('selected', [$flagged->reference])->call('start', 'reject')->call('confirm')->assertHasErrors('reason');
    }

    public function test_queue_filters(): void
    {
        $this->submit();
        $this->submit(['name' => 'Accra College', 'location' => ['country' => 'GH']]);
        $this->submit(['phone' => '5'], $this->institution());
        $this->signIn(UserRole::MODERATOR);

        Livewire::test(Admin\Queue::class)
            ->set('filters.country', 'GH')->assertSee('Accra College')->assertDontSee('Lake University')
            ->set('filters.country', 'KE')->assertSee('Lake University')->assertSee('Old Name College')
            ->set('filters.kind', 'update')->assertDontSee('Lake University')
            ->call('clearFilters')->set('filters.flag', 'possible_duplicate')->assertDontSee('Accra College')
            ->call('clearFilters')->set('filters.submitter', 'no-such-person')->assertDontSee('Accra College');
    }

    public function test_a_batch_is_approved_and_the_sender_gets_one_summary(): void
    {
        Mail::fake();
        $partner = $this->userWithRole(UserRole::PARTNER);
        $batch = '01jz0000000000000000000000';
        foreach (['One', 'Two'] as $name) {
            Submission::create([
                'kind' => 'create', 'status' => 'pending', 'batch_id' => $batch, 'user_id' => $partner->id, 'checked_at' => now(),
                'payload' => ['name' => $name, 'type' => 'college', 'ownership_type' => 'public', 'location' => ['country' => 'KE']],
            ]);
        }
        $this->signIn(UserRole::MODERATOR);

        $this->get('/admin/batches')->assertSee($partner->email);
        Livewire::test(Admin\BatchPage::class, ['batch' => $batch])
            ->call('start', 'approve')->assertSet('preview', ['would_process' => 2, 'would_skip' => 0])
            ->call('confirm');

        $this->assertDatabaseCount('institutions', 2);
        Mail::assertQueued(BatchReviewed::class, 1);
        Mail::assertNotQueued(SubmissionReviewed::class);
    }

    public function test_an_institution_is_edited(): void
    {
        $institution = $this->institution();
        $tag = Tag::create(['name' => 'STEM', 'slug' => 'stem']);
        $this->signIn(UserRole::MODERATOR);

        $page = Livewire::test(Admin\InstitutionPage::class, ['institution' => $institution])
            ->call('save')->assertHasErrors('form.data')
            ->set('verifiedOn', today()->toDateString())->call('save')->assertHasNoErrors()
            ->set('form.data.phone', '123')->set('form.data.location.city', 'Mombasa')->call('save')->assertHasNoErrors()
            ->set('tags', ['stem'])->call('saveTags')
            ->set('contact', ['type' => 'email', 'label' => 'Office', 'value' => 'nope'])->call('addContact')->assertHasErrors('contact.value')
            ->set('contact.value', 'office@example.org')->call('addContact')->assertHasNoErrors()
            ->call('editProgram')->set('program.name', 'Law')->set('program.level', 'degree')->call('saveProgram')->assertHasNoErrors();

        $institution->refresh();
        $this->assertSame('123', $institution->phone);
        $this->assertSame('Mombasa', $institution->location->city);
        $this->assertStringStartsWith(today()->toDateString(), $institution->last_verified_on);
        $this->assertTrue($institution->tags->contains($tag));
        $this->assertSame(1, $institution->contacts()->count());
        $program = $institution->programs()->sole();

        $page->call('editProgram', $program->id)->set('program.duration', '4 years')->call('saveProgram')->assertHasNoErrors();
        $this->assertSame('4 years', $program->refresh()->duration);

        // Moderators cannot delete.
        $page->call('delete')->assertForbidden();
        Livewire::test(Admin\InstitutionPage::class, ['institution' => $institution])->call('deleteProgram', $program->id)->assertForbidden();
        $this->assertNotSoftDeleted($institution);
    }

    public function test_an_admin_deletes_and_restores(): void
    {
        $institution = $this->institution();
        $this->signIn(UserRole::ADMIN);

        Livewire::test(Admin\InstitutionPage::class, ['institution' => $institution])->call('delete')->assertRedirect(route('admin.institutions'));
        $this->assertSoftDeleted($institution);
        Livewire::test(Admin\Institutions::class)->set('deleted', true)->assertSee('Old Name College')->call('restore', $institution->id);
        $this->assertNotSoftDeleted($institution);
    }

    public function test_tags(): void
    {
        $this->signIn(UserRole::ADMIN);
        Livewire::test(Admin\Tags::class)
            ->set('name', 'Open Learning')->call('save')->assertHasNoErrors()
            ->set('name', 'Other')->set('slug', 'open-learning')->call('save')->assertHasErrors('slug')
            ->call('edit', Tag::sole()->id)->set('name', 'Distance')->call('save')->assertHasNoErrors()
            ->assertSee('Distance')->call('delete', Tag::sole()->id);
        $this->assertDatabaseCount('tags', 0);
    }

    public function test_users_and_tokens(): void
    {
        $admin = $this->signIn(UserRole::ADMIN);
        $user = $this->userWithRole(UserRole::CONTRIBUTOR);

        $page = Livewire::test(Admin\Users::class)
            ->call('manage', $user->id)->set('newRole', 'partner')->call('changeRole')
            ->set('tokenName', 'import job')->call('issueToken')->assertHasNoErrors();
        $this->assertSame(UserRole::PARTNER, $user->refresh()->role);
        $this->assertSame(1, $user->tokens()->count());
        $this->assertStringContainsString('|', $page->get('token'));
        $page->set('managing', false)->assertSet('token', '');

        $page->call('manage', $user->id)->call('setDisabled', true);
        $this->assertTrue($user->refresh()->isDisabled());
        $this->assertSame(0, $user->tokens()->count());

        $page->call('manage', $admin->id)->set('newRole', 'moderator')->call('changeRole')->call('setDisabled', true);
        $this->assertSame(UserRole::ADMIN, $admin->refresh()->role);
        $this->assertFalse($admin->isDisabled());
    }

    public function test_the_token_of_a_disabled_user_stops_working(): void
    {
        $user = $this->userWithRole(UserRole::ADMIN);
        $token = app(UserService::class)->issueToken($user, 'x', 1)->data;
        $user->forceFill(['disabled_at' => now()])->save();

        $this->withToken($token)->getJson('/api/v1/admin/submissions')->assertForbidden();
    }

    public function test_the_dashboard_warns_when_checks_stop(): void
    {
        $submission = $this->submit();
        $this->signIn(UserRole::MODERATOR);
        $this->get('/admin')->assertOk()->assertDontSee('worker may have stopped');

        Submission::whereKey($submission->id)->toBase()->update(['checked_at' => null, 'updated_at' => now()->subHour()]);
        $this->get('/admin')->assertSee('worker may have stopped');
    }

    public function test_panels_send_a_strict_content_security_policy(): void
    {
        $policy = $this->get('/contribute')->assertOk()->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);
        $this->assertStringNotContainsString('unsafe-inline', $policy);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[^']{20,}'/", $policy);
    }

    public function test_staff_are_sent_from_the_submission_panel_to_the_admin_panel(): void
    {
        $slug = $this->institution()->slug;
        $this->signIn(UserRole::ADMIN);

        foreach (['', '/new', "/correct/$slug", '/track', '/mine', '/import', '/import/template', '/sign-in', '/sign-in/abc'] as $page) {
            $this->get('/contribute'.$page)->assertRedirect(route('admin.dashboard'));
        }

        $this->post('/contribute/sign-in/abc')->assertRedirect(route('admin.dashboard'));
        $this->get('/')->assertOk()->assertSee('Admin panel')->assertDontSee('href="'.route('contribute.home').'"', false);
    }

    public function test_staff_add_an_institution_and_import_a_file(): void
    {
        $this->signIn(UserRole::MODERATOR);
        $this->get('/admin/institutions/new')->assertOk();
        Livewire::test(Admin\InstitutionCreate::class)
            ->call('save')->assertHasErrors('form.data.name')
            ->set('form.data.name', 'Hill College')->set('form.data.type', 'college')->set('form.data.ownership_type', 'public')
            ->set('form.data.location.country', 'KE')
            ->call('addProgram')->set('form.data.programs.0.name', 'Law')->set('form.data.programs.0.level', 'degree')
            ->call('save')->assertHasNoErrors()->assertRedirect(route('admin.institution', Institution::sole()));
        $this->assertSame('Law', Institution::sole()->programs()->sole()->name);

        $this->get('/admin/import')->assertOk()->assertSee('published without review');
        $this->get('/admin/import/template')->assertDownload();
        $csv = "name,type,ownership_type,location.country,source_url\nLake University,university,public,KE,https://example.org\n";
        $this->post('/admin/import', ['file' => UploadedFile::fake()->createWithContent('a.csv', $csv), 'accept_licence' => '1'])
            ->assertRedirect(route('admin.import'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('institutions', ['name' => 'Lake University']);

        $this->signIn(UserRole::PARTNER);
        Livewire::test(Admin\InstitutionCreate::class)->assertForbidden();
        $this->get('/admin/import')->assertForbidden();
    }

    public function test_the_dashboard_counts_unconfirmed_submissions(): void
    {
        $submission = Submission::create(['kind' => 'create', 'status' => 'unverified', 'payload' => ['name' => 'Quiet College'], 'submitter_email' => 'a@example.org']);
        $this->signIn(UserRole::MODERATOR);

        Livewire::test(Admin\Dashboard::class)->assertViewHas('unconfirmed', 1)->assertViewHas('waiting', 0)->assertSee('Email not confirmed');
        $this->get('/admin/submissions?f[status]=unverified')->assertOk()->assertSee('Quiet College');
        $this->get("/admin/submissions/$submission->reference")->assertOk()->assertSee('has not confirmed their email');
    }
}
