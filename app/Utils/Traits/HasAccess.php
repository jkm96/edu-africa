<?php

namespace App\Utils\Traits;

use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Abilities, API tokens and sign-out, for contributors and staff alike.
 */
trait HasAccess
{
    use HasApiTokens;

    /**
     * The role, the account and the current token must all allow the ability.
     */
    public function hasAbility(string $ability): bool
    {
        /** @var PersonalAccessToken|null $token */
        $token = $this->currentAccessToken();

        return ! $this->isDisabled()
            && in_array($ability, $this->role->abilities(), true)
            && ($token === null ? $this->canUseBrowser() : $token->can($ability));
    }

    /**
     * Whether abilities also apply without an API token.
     */
    protected function canUseBrowser(): bool
    {
        return true;
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    /**
     * End every session and revoke every API token. The caller saves the account.
     */
    public function signOutEverywhere(): void
    {
        $this->session_version++;
        $this->setRememberToken(Str::random(60));
        $this->tokens()->delete();
    }
}
