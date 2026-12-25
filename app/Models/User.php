<?php

namespace App\Models;

use App\Utils\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * @property UserRole $role
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The role and the security columns are deliberately not mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /** @var array<string, mixed> */
    protected $attributes = ['role' => 'contributor', 'session_version' => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password_set_at' => 'datetime',
            'disabled_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * @return HasMany<Submission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    /**
     * The role, the account and the current token must all allow the ability.
     */
    public function hasAbility(string $ability): bool
    {
        /** @var PersonalAccessToken|null $token */
        $token = $this->currentAccessToken();

        // In a browser, staff can do nothing before two-factor authentication is on.
        if ($token === null && $this->isStaff() && ! $this->canUseAdminPanel()) {
            return false;
        }

        return ! $this->isDisabled()
            && in_array($ability, $this->role->abilities(), true)
            && ($token === null || $token->can($ability));
    }

    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    /**
     * Staff may use the admin panel only with two-factor authentication.
     */
    public function canUseAdminPanel(): bool
    {
        return $this->isStaff() && ! $this->isDisabled() && $this->hasEnabledTwoFactorAuthentication();
    }

    /**
     * End every session and revoke every API token. The caller saves the user.
     */
    public function signOutEverywhere(): void
    {
        $this->session_version++;
        $this->setRememberToken(Str::random(60));
        $this->tokens()->delete();
    }

    /**
     * Only staff have a password. Others sign in with an emailed link.
     */
    public function sendPasswordResetNotification($token): void
    {
        if ($this->isStaff() && ! $this->isDisabled()) {
            $this->notify(new ResetPassword($token));
        }
    }
}
