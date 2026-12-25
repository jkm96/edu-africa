<?php

namespace Tests\Feature;

use App\Mail\SignInLinkMail;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\StaffInvitation;
use App\Utils\Enums\UserRole;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SignInTest extends TestCase
{
    use RefreshDatabase;

    private function requestLink(string $email): ?string
    {
        Mail::fake();
        $this->post('/contribute/sign-in', ['email' => $email])->assertSessionHas('sent');

        return Mail::queued(SignInLinkMail::class)->first()?->token;
    }

    public function test_a_link_creates_an_account_and_attaches_earlier_submissions(): void
    {
        $submission = Submission::create([
            'kind' => 'create', 'status' => 'unverified', 'payload' => ['name' => 'X'], 'submitter_email' => 'new@example.org',
        ]);
        $token = $this->requestLink('New@Example.org');

        $this->get("/contribute/sign-in/$token")->assertOk();
        $this->assertGuest();
        $this->post("/contribute/sign-in/$token")->assertRedirect(route('contribute.mine'));

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::CONTRIBUTOR, $user->role);
        $this->assertSame($user->id, $submission->refresh()->user_id);
        $this->assertSame('unverified', $submission->status->value);
        $this->get('/contribute/mine')->assertOk()->assertSee('Confirm and send');
    }

    public function test_a_link_works_once_and_only_for_fifteen_minutes(): void
    {
        $token = $this->requestLink('a@example.org');
        $this->post("/contribute/sign-in/$token")->assertRedirect(route('contribute.mine'));
        $this->post('/contribute/sign-out');
        $this->post("/contribute/sign-in/$token")->assertSessionHasErrors('email');
        $this->assertGuest();

        $token = $this->requestLink('a@example.org');
        $this->post('/contribute/sign-in/'.$token.'x')->assertSessionHasErrors('email');
        $this->travel(16)->minutes();
        $this->post("/contribute/sign-in/$token")->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('sign_in_links', ['token_hash' => $token]);
    }

    public function test_staff_and_disabled_users_get_no_link_but_the_same_reply(): void
    {
        $staff = $this->userWithRole(UserRole::MODERATOR);
        $disabled = $this->userWithRole(UserRole::PARTNER);
        $disabled->forceFill(['disabled_at' => now()])->save();

        $this->assertNull($this->requestLink($staff->email));
        Mail::assertQueued(SignInLinkMail::class, 1);
        $this->assertNull($this->requestLink($disabled->email));
        Mail::assertNothingQueued();
        $this->assertDatabaseCount('sign_in_links', 0);
    }

    public function test_someone_promoted_after_asking_cannot_use_the_link(): void
    {
        $user = $this->userWithRole(UserRole::CONTRIBUTOR);
        $token = $this->requestLink($user->email);
        $user->role = UserRole::MODERATOR;
        $user->save();

        $this->post("/contribute/sign-in/$token")->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_links_are_limited_per_address(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->requestLink('a@example.org');
        }

        $this->post('/contribute/sign-in', ['email' => 'a@example.org'])->assertSessionHasErrors('email');
        $this->requestLink('b@example.org');
    }

    public function test_only_active_staff_can_sign_in_with_a_password(): void
    {
        $this->post('/admin/login', ['email' => $this->userWithRole(UserRole::PARTNER)->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $staff = $this->userWithRole(UserRole::MODERATOR);
        $this->post('/admin/login', ['email' => $staff->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/admin/login', ['email' => $staff->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($staff);
        $this->get('/admin')->assertRedirect(route('admin.two-factor'));

        $this->post('/admin/logout');
        $staff->forceFill(['disabled_at' => now()])->save();
        $this->post('/admin/login', ['email' => $staff->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_staff_set_up_two_factor_and_then_need_a_code(): void
    {
        $staff = $this->userWithRole(UserRole::MODERATOR);
        $this->post('/admin/login', ['email' => $staff->email, 'password' => 'password']);
        $this->get('/admin/two-factor')->assertRedirect(route('password.confirm'));
        $this->post('/admin/user/confirm-password', ['password' => 'password']);
        $this->post('/admin/user/two-factor-authentication');
        $this->get('/admin/two-factor')->assertOk()->assertSee('<svg', false);
        $this->get('/admin')->assertRedirect(route('admin.two-factor'));

        $secret = decrypt($staff->refresh()->two_factor_secret);
        $this->post('/admin/user/confirmed-two-factor-authentication', ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertSessionHasNoErrors();
        $this->get('/admin/two-factor')->assertSee($staff->refresh()->recoveryCodes()[0]);
        $this->get('/admin')->assertOk();

        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => $staff->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->post('/admin/two-factor-challenge', ['recovery_code' => $staff->recoveryCodes()[0]])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($staff);
    }

    public function test_password_reset_does_not_reveal_accounts_and_is_only_for_staff(): void
    {
        Notification::fake();
        $staff = $this->userWithRole(UserRole::ADMIN);
        $partner = $this->userWithRole(UserRole::PARTNER);

        foreach ([$staff->email, $partner->email, 'nobody@example.org'] as $email) {
            $this->post('/admin/forgot-password', ['email' => $email])->assertSessionHas('status')->assertSessionHasNoErrors();
        }

        Notification::assertSentTo($staff, ResetPassword::class);
        Notification::assertNotSentTo($partner, ResetPassword::class);
    }

    public function test_an_invitation_works_until_a_password_is_set(): void
    {
        Notification::fake();
        $this->artisan('admin:invite', ['email' => 'Boss@example.org', '--role' => 'admin'])->assertSuccessful();
        $user = User::where('email', 'boss@example.org')->sole();
        $this->assertSame(UserRole::ADMIN, $user->role);

        $url = null;
        Notification::assertSentTo($user, StaffInvitation::class, function ($notification) use ($user, &$url) {
            $url = $notification->toMail($user)->actionUrl;

            return true;
        });

        $this->get($url.'x')->assertForbidden();
        $form = $this->get($url)->assertRedirect()->headers->get('Location');
        $this->get($form)->assertOk();
        $token = basename((string) parse_url($form, PHP_URL_PATH));
        $weak = ['token' => $token, 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short'];
        $this->post('/admin/reset-password', $weak)->assertSessionHasErrors('password');
        $good = ['password' => 'a-long-password-1', 'password_confirmation' => 'a-long-password-1'] + $weak;
        $this->post('/admin/reset-password', $good)->assertSessionHasNoErrors();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'a-long-password-1'])->assertRedirect('/admin');
        $this->post('/admin/logout');

        $this->get($url)->assertForbidden();
        $this->artisan('admin:invite', ['email' => $user->email, '--role' => 'admin'])->assertFailed();
    }

    public function test_disabling_or_changing_a_role_ends_the_session(): void
    {
        $token = $this->requestLink('a@example.org');
        $this->post("/contribute/sign-in/$token");
        $this->get('/contribute/mine')->assertOk();

        $user = User::sole();
        $user->signOutEverywhere();
        $user->save();
        $this->app['auth']->forgetGuards();

        $this->get('/contribute/mine')->assertRedirect(route('contribute.sign-in'));
    }

    public function test_a_lost_phone_can_be_reset(): void
    {
        $user = $this->signIn(UserRole::ADMIN);
        $this->artisan('admin:reset-two-factor', ['email' => $user->email])->assertSuccessful();
        $this->assertFalse($user->refresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_recovery_codes_can_be_downloaded_after_setup(): void
    {
        $url = route('admin.two-factor.codes');
        $confirmed = ['auth.password_confirmed_at' => time()];
        $this->get($url)->assertRedirect(route('login'));

        $this->signIn(UserRole::PARTNER);
        $this->withSession($confirmed)->get($url)->assertForbidden();

        $this->signIn(UserRole::ADMIN, twoFactor: false);
        $this->withSession($confirmed)->get($url)->assertNotFound();

        $user = $this->signIn(UserRole::ADMIN);
        $this->withSession(['auth.password_confirmed_at' => 0])->get($url)->assertRedirect(route('password.confirm'));
        $this->withSession($confirmed)->get(route('admin.two-factor'))->assertSee($url);

        $response = $this->get($url)->assertOk()->assertDownload('eduafrika-recovery-codes.txt');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString($user->recoveryCodes()[0], $response->streamedContent());
    }
}
