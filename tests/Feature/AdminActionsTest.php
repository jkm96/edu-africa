<?php

namespace Tests\Feature;

use App\Jobs\RebuildExports;
use App\Livewire\Admin;
use App\Livewire\Contribute\Find;
use App\Models\Contact;
use App\Models\Program;
use App\Models\Submission;
use App\Models\User;
use App\Services\Admin\DashboardStats;
use App\Services\Institution\InstitutionServiceInterface;
use App\Utils\Enums\AdminRole;
use App\Utils\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminActionsTest extends TestCase
{
    use RefreshDatabase;

    private function program(): Program
    {
        $program = Program::factory()->create();
        $program->institution->update(['name' => 'Hidden College']);

        return $program;
    }

    public function test_a_deactivated_institution_is_hidden_from_every_public_page(): void
    {
        Storage::fake('local');
        $program = $this->program();
        $institution = $program->institution;
        $contact = Contact::create(['institution_id' => $institution->id, 'type' => 'email', 'label' => 'Office', 'value' => 'o@example.org']);
        $paths = [
            "/api/v1/institutions/{$institution->id}", "/api/v1/institutions/{$institution->slug}",
            "/api/v1/institutions/{$institution->id}/programs", "/api/v1/institutions/{$institution->id}/contacts",
            "/api/v1/institutions/{$institution->id}/contacts/{$contact->id}",
            "/api/v1/programs/{$program->id}", "/api/v1/programs/{$program->slug}", "/contribute/correct/{$institution->slug}",
        ];
        $check = function (bool $visible) use ($paths, $institution) {
            foreach ($paths as $path) {
                $this->get($path)->assertStatus($visible ? 200 : 404);
            }
            foreach (['institutions', 'programs'] as $list) {
                $this->getJson("/api/v1/{$list}")->assertOk()->assertJsonCount((int) $visible, 'data');
                $this->artisan('data:export')->assertSuccessful();
                $this->assertCount((int) $visible, Storage::disk('local')->json("exports/{$list}.json"));
            }
            $find = Livewire::test(Find::class)->set('search', 'Hidden');
            $visible ? $find->assertSee('Hidden College') : $find->assertDontSee('Hidden College');
            $this->assertSame(array_fill_keys(['institutions', 'programs', 'countries'], (int) $visible), app(DashboardStats::class)->catalogue());
            $this->get('/')->assertViewHas('catalogue', fn ($catalogue) => $catalogue['institutions'] === (int) $visible);
            $response = $this->postJson('/api/v1/submissions', [
                'kind' => 'update', 'institution' => $institution->slug, 'email' => 'a@example.org', 'accept_licence' => true, 'data' => ['phone' => '+254711111111'],
            ]);
            $visible ? $response->assertSuccessful() : $response->assertJsonValidationErrorFor('institution');
        };

        $check(true);
        app(InstitutionServiceInterface::class)->deactivate($institution->id, 'Closed');
        $check(false);
        app(InstitutionServiceInterface::class)->activate($institution->id);
        $check(true);
    }

    public function test_an_admin_deactivates_with_a_reason_and_can_still_edit(): void
    {
        $program = $this->program();
        $institution = $program->institution;
        $admin = $this->signIn(AdminRole::ADMIN);

        $page = Livewire::test(Admin\InstitutionPage::class, ['institution' => $institution])
            ->call('deactivate')->assertHasErrors('reason');
        $this->assertTrue($institution->refresh()->isActive());

        $page->set('reason', 'Under dispute')->call('deactivate')->assertHasNoErrors()->assertSee('Under dispute');
        $this->assertFalse($institution->refresh()->isActive());
        $this->assertSame($admin->id, $institution->revisions()->latest('id')->first()->admin_id);

        $page->call('editProgram', $program->id)->set('program.duration', '3 years')->call('saveProgram')->assertHasNoErrors();
        $this->assertSame('3 years', $program->refresh()->duration);
        $page->set('form.data.phone', '+254722222222')->call('save')->assertHasNoErrors();
        $this->assertSame('+254722222222', $institution->refresh()->phone);

        Livewire::test(Admin\Institutions::class)->assertSee('Hidden College')->set('deactivated', true)->assertSee('Hidden College');
        $page->call('ask', 'activate')->call('proceed');
        $this->assertTrue($institution->refresh()->isActive());
        $this->assertNull($institution->deactivation_reason);
        Livewire::test(Admin\Institutions::class)->set('deactivated', true)->assertDontSee('Hidden College');
    }

    public function test_an_admin_rebuilds_the_downloads(): void
    {
        Queue::fake();
        $this->signIn(AdminRole::ADMIN);
        Livewire::test(Admin\Institutions::class)->assertSee('Public downloads')->call('rebuildDownloads');
        Queue::assertPushed(RebuildExports::class);

        Storage::fake('local');
        (new RebuildExports)->handle();
        Storage::disk('local')->assertExists('exports/institutions.csv');
        Livewire::test(Admin\Institutions::class)->assertSee('Last built');
    }

    public function test_moderators_cannot_use_these_actions(): void
    {
        Queue::fake();
        $institution = $this->program()->institution;
        $this->signIn(AdminRole::MODERATOR);

        Livewire::test(Admin\InstitutionPage::class, ['institution' => $institution])
            ->assertDontSee('Deactivate institution')->set('reason', 'x')->call('deactivate')->assertForbidden();
        Livewire::test(Admin\InstitutionPage::class, ['institution' => $institution])->call('activate')->assertForbidden();
        Livewire::test(Admin\Institutions::class)->assertDontSee('Public downloads')->call('rebuildDownloads')->assertForbidden();
        Livewire::test(Admin\Senders::class)->assertForbidden();

        $this->assertTrue($institution->refresh()->isActive());
        Queue::assertNothingPushed();
    }

    public function test_an_admin_erases_a_sender_without_an_account(): void
    {
        $submission = Submission::create([
            'kind' => 'create', 'status' => 'approved', 'submitter_email' => "o'neil@example.org",
            'payload' => ['name' => 'X', 'email' => "o'neil@example.org"],
        ]);
        $this->signIn(AdminRole::ADMIN);

        $page = Livewire::test(Admin\Senders::class)->assertSee("o'neil@example.org")
            ->call('ask', 'erase', ['email' => "o'neil@example.org"])->assertSee("Erase o'neil@example.org?");
        $this->assertNotNull($submission->refresh()->submitter_email);

        $page->call('proceed')->assertSet('showingRemaining', true)->assertSee('the contents of submissions');
        $this->assertNull($submission->refresh()->submitter_email);
    }

    public function test_an_admin_erases_a_contributor_account(): void
    {
        $user = $this->accountWithRole(UserRole::CONTRIBUTOR);
        $this->signIn(AdminRole::ADMIN);

        Livewire::test(Admin\Contributors::class)->call('manage', $user->id)->assertSee('Erase personal data')
            ->call('ask', 'erase', ['email' => $user->email])->call('proceed')
            ->assertOk()->assertSet('managing', false)->assertSet('showingRemaining', false);
        $this->assertSame(0, User::count());

        $staff = $this->accountWithRole(AdminRole::MODERATOR);
        Livewire::test(Admin\Team::class)->call('manage', $staff->id)->assertDontSee('Erase personal data');
    }
}
