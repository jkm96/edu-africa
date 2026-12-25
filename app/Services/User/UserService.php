<?php

namespace App\Services\User;

use App\Models\User;
use App\Services\Account\AccountService;
use App\Support\ServiceResponse;
use App\Utils\Enums\UserRole;
use Illuminate\Support\Str;

/**
 * Contributors and partners.
 */
class UserService extends AccountService
{
    protected function model(): string
    {
        return User::class;
    }

    /** data: User */
    public function changeRole(User $user, UserRole $role): ServiceResponse
    {
        return $this->assignRole($user, $role);
    }

    public function findOrCreate(string $email): User
    {
        $email = Str::lower(trim($email));

        return User::firstOrCreate(['email' => $email], [
            'name' => Str::before($email, '@'),
            'password' => Str::random(40),
        ]);
    }
}
