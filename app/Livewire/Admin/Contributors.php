<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ErasesContributors;
use App\Models\User;
use App\Services\User\UserService;
use App\Support\ServiceResponse;
use App\Utils\Enums\UserRole;

class Contributors extends AccountsComponent
{
    use ErasesContributors;

    protected function confirmations(): array
    {
        return parent::confirmations() + ['erase' => $this->eraseQuestion()];
    }

    protected function erased(): void
    {
        // The account that the modal shows is gone.
        $this->reset('managing', 'accountId', 'token');
    }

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
