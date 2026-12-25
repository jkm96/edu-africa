<?php

namespace App\Services\SignIn;

use App\Exceptions\ApiException;
use App\Mail\SignInLinkMail;
use App\Models\SignInLink;
use App\Models\Submission;
use App\Models\User;
use App\Support\BaseService;
use App\Support\HourlyLimit;
use App\Support\ServiceResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Passwordless sign-in for contributors and partners.
 */
class SignInService extends BaseService
{
    /**
     * Email a sign-in link. The answer never shows whether the address has an account.
     */
    public function requestLink(string $email, string $ip): ServiceResponse
    {
        return $this->execute(function () use ($email, $ip) {
            $email = Str::lower(trim($email));
            HourlyLimit::hit(['sign-in-ip:'.$ip => 10, 'sign-in-email:'.hash('sha256', $email) => 5]);

            $user = User::where('email', $email)->first();

            if ($user?->isDisabled()) {
                return;
            }

            // A link would let staff skip two-factor authentication.
            $token = $user?->isStaff() ? null : Str::random(64);

            if ($token !== null) {
                SignInLink::create([
                    'email' => $email,
                    'token_hash' => hash('sha256', $token),
                    'expires_at' => now()->addMinutes(15),
                ]);
            }

            Mail::to($email)->queue(new SignInLinkMail($token));
        }, __('Unable to send the link'), __('Check your email for a sign-in link.'));
    }

    /**
     * Use up a link and return its user, created if new. data: User
     */
    public function useLink(string $token): ServiceResponse
    {
        return $this->execute(fn () => DB::transaction(function () use ($token) {
            $link = SignInLink::where('token_hash', hash('sha256', $token))->lockForUpdate()->first();

            if ($link === null || $link->expires_at->isPast()) {
                throw new ApiException(410, __('This link has expired or was already used.'));
            }

            SignInLink::where('email', $link->email)->delete();

            $user = User::firstOrCreate(
                ['email' => $link->email],
                ['name' => Str::before($link->email, '@'), 'password' => Str::random(40)]
            );

            if ($user->isStaff() || $user->isDisabled()) {
                throw new ApiException(403, __('This account cannot sign in with a link.'));
            }

            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            Submission::whereNull('user_id')->where('submitter_email', $link->email)->update(['user_id' => $user->id]);

            return $user;
        }), __('Unable to sign in'));
    }
}
