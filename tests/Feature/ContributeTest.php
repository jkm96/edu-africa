<?php

namespace Tests\Feature;

use App\Livewire\Contribute;
use App\Mail\ConfirmSubmission;
use App\Models\Institution;
use App\Models\Location;
use App\Models\Submission;
use App\Utils\Enums\AdminRole;
use App\Utils\Enums\SubmissionStatus;
use App\Utils\Enums\UserRole;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ContributeTest extends TestCase
{
    use RefreshDatabase;

    private function filledForm(string $name = 'Lake University'): Testable
    {
        return Livewire::test(Contribute\Submit::class)
            ->set('form.data.name', $name)
            ->set('form.data.type', 'university')
            ->set('form.data.ownership_type', 'public')
            ->set('form.data.location.country', 'KE');
    }

    private function institution(): Institution
    {
        return Institution::create([
            'name' => 'Old Name College', 'type' => 'college', 'ownership_type' => 'public', 'phone' => '111',
            'location_id' => Location::match(['country' => 'KE', 'city' => 'Nairobi', 'latitude' => -1.29, 'longitude' => 36.82])->id,
        ]);
    }

    public function test_a_guest_adds_an_institution_step_by_step(): void
    {
        Mail::fake();
        $page = Livewire::test(Contribute\Submit::class)
            ->call('next')->assertHasErrors(['form.data.name', 'form.data.type'])->assertSet('step', 1)
            ->set('form.data.name', ' Lake University ')->set('form.data.type', 'university')->set('form.data.ownership_type', 'public')
            ->call('next')->assertHasNoErrors()->assertSet('step', 2)
            ->call('next')->assertHasErrors('form.data.location.country')
            ->set('form.data.location.country', 'KE')
            ->call('next')->assertSet('step', 3)
            ->call('addProgram')->call('next')->assertHasErrors('form.data.programs.0.name')
            ->set('form.data.programs.0.name', 'Law')->set('form.data.programs.0.level', 'degree')
            ->call('next')->assertSet('step', 4)
            ->call('send')->assertHasErrors(['email', 'accepted'])
            ->set('email', 'me@example.org')->set('accepted', true)
            ->call('send')->assertHasNoErrors();

        $submission = Submission::sole();
        $page->assertSee($submission->reference);
        $this->assertSame('unverified', $submission->status->value);
        $this->assertSame('Lake University', $submission->payload['name']);
        $this->assertSame([['name' => 'Law', 'level' => 'degree']], $submission->payload['programs']);
        $this->assertNotNull($submission->licence_accepted_at);
        Mail::assertQueued(ConfirmSubmission::class);
    }

    public function test_the_hidden_field_stops_bots(): void
    {
        $this->filledForm()->set('email', 'a@example.org')->set('accepted', true)->set('nickname', 'x')
            ->call('send')->assertHasErrors('nickname');
        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_a_correction_contains_only_changes(): void
    {
        $this->signIn(UserRole::CONTRIBUTOR);
        $institution = $this->institution();

        $page = Livewire::test(Contribute\Submit::class, ['institution' => $institution])
            ->set('accepted', true)
            ->call('send')->assertHasErrors('form.data')
            ->set('form.data.phone', '')->set('form.data.website_url', 'https://example.org')
            ->call('send')->assertHasNoErrors();
        $this->assertEquals(['phone' => null, 'website_url' => 'https://example.org'], Submission::sole()->payload);

        Livewire::test(Contribute\Submit::class, ['institution' => $institution])
            ->set('accepted', true)->set('form.data.location.city', 'Thika')->call('send')->assertHasNoErrors();
        $location = Submission::latest('id')->first()->payload['location'];
        $this->assertSame('Thika', $location['city']);
        $this->assertSame('KE', $location['country']);
        $this->assertArrayHasKey('latitude', $location);
        $page->assertOk();
    }

    public function test_the_panel_and_the_api_share_one_limit(): void
    {
        Mail::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->filledForm("University $i")->set('email', "a$i@example.org")->set('accepted', true)->call('send')->assertHasNoErrors();
        }

        $this->filledForm()->set('email', 'b@example.org')->set('accepted', true)->call('send')
            ->assertDispatched('global-toast', fn ($name, $params) => $params['details']['type'] === 'error');
        $this->postJson('/api/v1/submissions', [
            'kind' => 'create', 'email' => 'c@example.org', 'accept_licence' => true,
            'data' => ['name' => 'Z', 'type' => 'college', 'ownership_type' => 'public', 'location' => ['country' => 'KE']],
        ])->assertTooManyRequests();
        $this->assertDatabaseCount('submissions', 5);
    }

    public function test_an_account_has_an_hourly_limit_by_role(): void
    {
        foreach ([UserRole::CONTRIBUTOR, UserRole::PARTNER] as $role) {
            $user = $this->signIn($role);
            RateLimiter::increment('submit-user:'.$user->id, 3600, $role->hourlySubmissions() - 1);
            $before = Submission::count();

            $this->filledForm('First')->set('accepted', true)->call('send')->assertHasNoErrors();
            $this->filledForm('Second')->set('accepted', true)->call('send')
                ->assertDispatched('global-toast', fn ($name, $params) => $params['details']['type'] === 'error');
            $this->assertSame($before + 1, Submission::count());
        }
    }

    public function test_tracking_is_limited_and_has_a_hidden_field(): void
    {
        $submission = Submission::create(['kind' => 'create', 'status' => 'rejected', 'payload' => ['name' => 'X'], 'rejection_reason' => 'Closed', 'submitter_email' => 'me@example.org']);
        $url = "/contribute/track?reference=$submission->reference&nickname=";

        $this->get($url.'x')->assertOk()->assertSee('Leave the hidden field empty')->assertDontSee('Closed');
        for ($i = 0; $i < 9; $i++) {
            $this->get($url)->assertOk()->assertSee('Closed');
        }
        $this->get($url)->assertTooManyRequests();
        // Neither the empty page nor signing in is affected.
        $this->get('/contribute/track')->assertOk();
        $this->get('/contribute/sign-in')->assertOk();
    }

    public function test_search_and_tracking(): void
    {
        $this->institution();
        $this->get('/contribute?q=old+name')->assertOk()->assertSee('Suggest a correction');
        $this->get('/contribute/correct/'.Institution::sole()->slug)->assertOk();

        $submission = Submission::create(['kind' => 'create', 'status' => 'rejected', 'payload' => ['name' => 'Secret'], 'rejection_reason' => 'Closed', 'submitter_email' => 'me@example.org']);
        $this->get("/contribute/track?reference=$submission->reference")->assertSee('Closed')->assertDontSee('Secret')->assertDontSee('me@example.org');
        $this->get('/contribute/track?reference=nope')->assertSee('No submission has this reference');
    }

    public function test_tracking_describes_corrections_and_new_institutions_differently(): void
    {
        foreach (['create' => 'It is now public.', 'update' => "The institution's page now shows your changes."] as $kind => $text) {
            $submission = Submission::create(['kind' => $kind, 'status' => 'approved', 'payload' => ['name' => 'Lake'], 'submitter_email' => 'me@example.org']);
            $page = $this->get("/contribute/track?reference=$submission->reference")->assertSee($text);

            if ($kind === 'update') {
                $page->assertDontSee('It is now public.');
            }

            foreach (SubmissionStatus::cases() as $status) {
                $this->assertTrue(trans()->has("panel.status_help.$kind.$status->value"), "$kind $status->value");
            }
        }
    }

    public function test_only_the_owner_can_withdraw_and_copy(): void
    {
        $this->signIn(UserRole::CONTRIBUTOR);
        $this->filledForm()->set('accepted', true)->call('send');
        $submission = Submission::sole();

        $this->signIn(UserRole::CONTRIBUTOR);
        $this->get('/contribute/mine')->assertDontSee('Lake University');
        $this->get("/contribute/new?copy=$submission->reference")->assertDontSee('Lake University');
        try {
            Livewire::test(Contribute\Mine::class)->call('ask', 'withdraw', ['reference' => $submission->reference])->call('proceed');
        } catch (ModelNotFoundException) {
        }
        $this->assertSame('pending', $submission->refresh()->status->value);

        $this->actingAs($submission->user, 'web');
        $page = Livewire::test(Contribute\Mine::class)->call('ask', 'withdraw', ['reference' => $submission->reference])->assertSee('Withdraw this submission?');
        $this->assertSame('pending', $submission->refresh()->status->value);
        $page->call('proceed');
        $this->assertSame('withdrawn', $submission->refresh()->status->value);
        Livewire::withQueryParams(['copy' => $submission->reference])->test(Contribute\Submit::class)->assertSet('form.data.name', 'Lake University');
    }

    public function test_partners_import_and_others_cannot(): void
    {
        $csv = "name,type,ownership_type,location.country\nLake University,university,public,KE\nBad,castle,public,KE\n";
        $file = fn () => UploadedFile::fake()->createWithContent('a.csv', $csv);

        $this->get('/contribute/import')->assertRedirect(route('contribute.sign-in'));
        $this->signIn(UserRole::CONTRIBUTOR);
        $this->get('/contribute/import')->assertForbidden();
        $this->post('/contribute/import', ['file' => $file(), 'accept_licence' => '1'])->assertForbidden();

        // A password alone must not let staff publish through the public panel.
        $this->signIn(AdminRole::MODERATOR, twoFactor: false);
        $this->post('/contribute/import', ['file' => $file(), 'accept_licence' => '1'])->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseCount('submissions', 0);

        $this->signIn(UserRole::PARTNER);
        $this->get('/contribute/import/template')->assertOk()->assertDownload();
        $this->post('/contribute/import', ['file' => $file()])->assertSessionHasErrors('accept_licence');
        $this->post('/contribute/import', ['file' => $file(), 'accept_licence' => '1'])->assertSessionHas('rejected', fn ($rows) => count($rows) === 1 && $rows[0]['line'] === 3);
        $this->get('/contribute/import')->assertOk()->assertSee('Imported files');
        $this->assertDatabaseCount('submissions', 1);
    }
}
