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
}
