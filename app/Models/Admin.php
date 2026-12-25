<?php

namespace App\Models;

use App\Utils\Enums\AdminRole;
use App\Utils\Traits\HasAccess;
use Database\Factories\AdminFactory;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * A moderator or admin. They sign in with a password and a code, on the admin guard.
 *
 * @property AdminRole $role
 */
class Admin extends Authenticatable
{
    /** @use HasFactory<AdminFactory> */
    use HasAccess, HasFactory, Notifiable, TwoFactorAuthenticatable;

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
    protected $attributes = ['role' => 'moderator', 'session_version' => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'two_factor_confirmed_at' => 'datetime',
            'password_set_at' => 'datetime',
            'disabled_at' => 'datetime',
            'password' => 'hashed',
            'role' => AdminRole::class,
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
     * The admin panel is open only with two-factor authentication.
     */
    public function canUseAdminPanel(): bool
    {
        return ! $this->isDisabled() && $this->hasEnabledTwoFactorAuthentication();
    }

    protected function canUseBrowser(): bool
    {
        return $this->canUseAdminPanel();
    }

    public function sendPasswordResetNotification($token): void
    {
        if (! $this->isDisabled()) {
            $this->notify(new ResetPassword($token));
        }
    }
}
