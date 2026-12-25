<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAccountIsActive;
use App\Livewire\Admin;
use App\Models\Submission;
use App\Models\User;
use App\Utils\Enums\AdminRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_change_their_own_name(): void
    {
        $admin = $this->signIn(AdminRole::MODERATOR);
        $this->get('/admin/profile')->assertOk()->assertSee($admin->email)->assertSee('Moderator');

        Livewire::test(Admin\Profile::class)
            ->set('name', ' ')->call('saveName')->assertHasErrors('name')
            ->set('name', 'Amina')->call('saveName')->assertHasNoErrors();

        $this->assertSame('Amina', $admin->refresh()->name);
        $this->assertSame(AdminRole::MODERATOR, $admin->role);
    }

    public function test_a_new_password_needs_the_current_one_and_ends_other_sessions(): void
    {
        $admin = $this->signIn(AdminRole::MODERATOR);
        $admin->forceFill(['password' => 'old-password-1'])->save();
        $admin->createToken('x');
        $version = $admin->session_version;

        $page = Livewire::test(Admin\Profile::class)
            ->set('password', 'new-password-1')->set('password_confirmation', 'new-password-1')
            ->set('currentPassword', 'wrong')->call('changePassword')->assertHasErrors('currentPassword');
        $page->set('currentPassword', 'old-password-1')
            ->set('password', 'short')->set('password_confirmation', 'short')->call('changePassword')->assertHasErrors('password');
        $this->assertTrue(Hash::check('old-password-1', $admin->refresh()->password));

        $page->set('password', 'new-password-1')->set('password_confirmation', 'new-password-1')
            ->call('changePassword')->assertHasNoErrors()->assertRedirect(route('admin.profile'));

        $this->assertTrue(Hash::check('new-password-1', $admin->refresh()->password));
        $this->assertSame(0, $admin->tokens()->count());
        $this->assertGreaterThan($version, $admin->session_version);

        // This session goes on, one from before the change does not.
        $key = EnsureAccountIsActive::sessionKey('admin');
        $this->assertSame($admin->session_version, session($key));
        $this->get('/admin/profile')->assertOk();
        $this->withSession([$key => $version])->get('/admin/profile')->assertRedirect(route('login'));
    }

    public function test_password_guesses_are_limited(): void
    {
        $this->signIn(AdminRole::MODERATOR)->forceFill(['password' => 'old-password-1'])->save();
        $page = Livewire::test(Admin\Profile::class)->set('currentPassword', 'wrong');

        for ($i = 0; $i < 5; $i++) {
            $page->call('changePassword');
        }

        $page->set('currentPassword', 'old-password-1')->call('changePassword')
            ->assertHasErrors('currentPassword')->assertSee('Too many attempts');
    }

    public function test_signing_out_elsewhere_keeps_this_session(): void
    {
        $admin = $this->signIn(AdminRole::MODERATOR);
        Livewire::test(Admin\Profile::class)->call('signOutElsewhere')->assertRedirect(route('admin.profile'));

        $this->assertSame($admin->refresh()->session_version, session(EnsureAccountIsActive::sessionKey('admin')));
        $this->get('/admin/profile')->assertOk();
    }

    public function test_staff_move_two_factor_to_a_new_phone(): void
    {
        $admin = $this->signIn(AdminRole::MODERATOR);
        $this->withSession(['auth.password_confirmed_at' => time()]);
        $this->get('/admin/two-factor')->assertOk()->assertSee('Move to a new phone')
            ->assertSeeLivewire(Admin\MoveTwoFactor::class)->assertSee('Remove two-factor authentication from the old phone?')
            ->assertSee('action="'.route('two-factor.disable').'"', false);

        $this->delete(route('two-factor.disable'))->assertRedirect('/admin/two-factor');
        $this->assertNull($admin->refresh()->two_factor_secret);
        $this->get('/admin')->assertRedirect(route('admin.two-factor'));
    }

    public function test_admins_see_everyone_who_submitted(): void
    {
        $user = User::factory()->create(['email' => 'account@example.org']);
        $staff = $this->signIn(AdminRole::ADMIN);
        $send = fn (string $name, string $status, array $sender) => Submission::create(['kind' => 'create', 'status' => $status, 'payload' => ['name' => $name]] + $sender);
        $send('First College', 'approved', ['submitter_email' => 'guest@example.org']);
        $send('Second College', 'unverified', ['submitter_email' => 'guest@example.org']);
        $send('Third College', 'pending', ['submitter_email' => 'account@example.org', 'user_id' => $user->id]);
        $send('Fourth College', 'rejected', ['user_id' => $user->id]);
        $send('Staff College', 'approved', ['admin_id' => $staff->id]);

        $page = Livewire::test(Admin\Senders::class)->assertSee('guest@example.org')->assertSee('account@example.org');
        $senders = $page->viewData('senders')->getCollection()->keyBy('email');
        $this->assertSame(['account@example.org', 'guest@example.org'], $senders->keys()->sort()->values()->all());
        $this->assertEquals([2, 1, 1, 0], [$senders['guest@example.org']->total, $senders['guest@example.org']->approved, $senders['guest@example.org']->unverified, $senders['guest@example.org']->pending]);
        $this->assertEquals([2, 'contributor'], [$senders['account@example.org']->total, $senders['account@example.org']->role]);
        $page->set('search', 'guest')->assertDontSee('account@example.org');

        // The link shows all of that person's submissions, whatever their status.
        $this->get(route('admin.queue', ['f' => ['status' => '', 'submitter' => 'guest@example.org']]))->assertOk()
            ->assertSee('First College')->assertSee('Second College')->assertDontSee('Third College');

        $this->get('/admin/users/senders')->assertRedirect(route('password.confirm'));
        $this->withSession(['auth.password_confirmed_at' => time()])->get('/admin/users/senders')->assertOk();
        $this->signIn(AdminRole::MODERATOR);
        Livewire::test(Admin\Senders::class)->assertForbidden();
    }
}
