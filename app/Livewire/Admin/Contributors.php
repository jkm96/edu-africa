<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Services\User\UserService;
use App\Support\ServiceResponse;
use App\Utils\Enums\UserRole;

class Contributors extends AccountsComponent
{
    protected function accounts(): UserService
    {
        return app(UserService::class);
    }

    protected function target(): User
    {
        return User::findOrFail($this->accountId);
    }

    protected function roles(): array
    {
        return UserRole::values();
    }

    protected function applyRole(string $role): ServiceResponse
    {
        return $this->accounts()->changeRole($this->target(), UserRole::from($role));
    }
}
