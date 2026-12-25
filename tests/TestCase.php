<?php

namespace Tests;

use App\Models\Admin;
use App\Models\User;
use App\Utils\Enums\AdminRole;
use App\Utils\Enums\UserRole;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    /**
     * @return ($role is AdminRole ? Admin : User)
     */
    protected function accountWithRole(UserRole|AdminRole $role): User|Admin
    {
        $account = $role instanceof AdminRole ? Admin::factory()->make() : User::factory()->make();
        $account->forceFill(['role' => $role])->save();

        return $account;
    }

    protected function actingAsRole(UserRole|AdminRole $role): User|Admin
    {
        return Sanctum::actingAs($this->accountWithRole($role), ['*']);
    }

    /**
     * Sign in to the panels, instead of whoever was signed in. Staff get two-factor authentication unless told otherwise.
     */
    protected function signIn(UserRole|AdminRole $role, bool $twoFactor = true): User|Admin
    {
        $account = $this->accountWithRole($role);

        if ($twoFactor && $account instanceof Admin) {
            $account->forceFill(Admin::factory()->withTwoFactor()->raw(['email' => $account->email]))->save();
            $account->forceFill(['role' => $role])->save();
        }

        Auth::forgetGuards();
        $this->actingAs($account, $account instanceof Admin ? 'admin' : 'web');

        return $account;
    }
}
