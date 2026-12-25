<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Models\Admin;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Do not reveal which addresses have an account.
        $this->app->bind(
            FailedPasswordResetLinkRequestResponse::class,
            fn ($app) => $app->make(SuccessfulPasswordResetLinkRequestResponse::class, ['status' => Password::RESET_LINK_SENT])
        );

        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::authenticateUsing($this->findStaff(...));

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));

        // Limiting by address alone would let anyone lock a moderator out.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.hash('sha256', Str::lower((string) $request->string('email')).'|'.$request->ip())),
            Limit::perMinute(20)->by('login-ip:'.$request->ip()),
        ]);
        // Fortify has no limiter for its password reset forms, so this one runs on all its routes (see config/fortify.php).
        RateLimiter::for('password-reset', fn (Request $request) => $request->routeIs('password.email', 'password.update') ? [
            Limit::perMinute(5)->by('password-reset:'.$request->ip()),
            Limit::perHour(20)->by('password-reset-hour:'.$request->ip()),
        ] : Limit::none());
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by('2fa:'.$request->session()->get('login.id')));
    }

    private function findStaff(Request $request): ?Admin
    {
        $admin = Admin::where('email', Str::lower((string) $request->string('email')))->first();
        $allowed = $admin !== null && ! $admin->isDisabled();

        // Always check a hash, so that the time taken does not show whether the account exists.
        static $dummy = null;
        $hash = $allowed ? $admin->password : ($dummy ??= Hash::make(Str::random()));

        return Hash::check((string) $request->string('password'), $hash) && $allowed ? $admin : null;
    }
}
