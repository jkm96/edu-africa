<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\User;
use App\Services\Admin\AdminService;
use App\Services\User\UserService;
use App\Utils\Enums\AdminRole;
use App\Utils\Enums\UserRole;

/**
 * One address can have a contributor account and a staff account. The role tells which is meant.
 */
trait FindsAccounts
{
    private function roleOption(): UserRole|AdminRole|null
    {
        $value = $this->option('role');

        if ($value === null) {
            return null;
        }

        return UserRole::tryFrom($value) ?? AdminRole::tryFrom($value)
            ?? $this->fail('Unknown role. Use one of: '.implode(', ', [...UserRole::values(), ...AdminRole::values()]));
    }

    private function findAccount(UserRole|AdminRole|null $role): User|Admin|null
    {
        $email = (string) $this->argument('email');
        $user = $role instanceof AdminRole ? null : app(UserService::class)->find($email);
        $admin = $role instanceof UserRole ? null : app(AdminService::class)->find($email);

        if ($user !== null && $admin !== null) {
            $this->fail("This address has a contributor account and a staff account. Add --role={$user->role->value} or --role={$admin->role->value}.");
        }

        return $user ?? $admin;
    }
}
