<?php

namespace Tests;

use App\Models\User;
use App\Utils\Enums\UserRole;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    protected function userWithRole(UserRole $role): User
    {
        $user = User::factory()->make();
        $user->role = $role;
        $user->save();

        return $user;
    }

    protected function actingAsRole(UserRole $role): User
    {
        return Sanctum::actingAs($this->userWithRole($role), ['*']);
    }

    /**
     * Sign in to the panels. Staff get two-factor authentication unless told otherwise.
     */
    protected function signIn(UserRole $role, bool $twoFactor = true): User
    {
        $user = $this->userWithRole($role);

        if ($twoFactor && $user->isStaff()) {
            $user->forceFill([
                'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
                'two_factor_recovery_codes' => encrypt('["one"]'),
                'two_factor_confirmed_at' => now(),
            ])->save();
        }

        $this->actingAs($user);

        return $user;
    }
}
