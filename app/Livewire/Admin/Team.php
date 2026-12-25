<?php

namespace App\Livewire\Admin;

use App\Models\Admin;
use App\Services\Admin\AdminService;
use App\Support\ServiceResponse;
use App\Utils\Enums\AdminRole;
use Illuminate\Validation\Rule;

class Team extends AccountsComponent
{
    public bool $inviting = false;

    public string $inviteEmail = '';

    public string $inviteRole = 'moderator';

    protected function accounts(): AdminService
    {
        return app(AdminService::class);
    }

    protected function target(): Admin
    {
        return Admin::findOrFail($this->accountId);
    }

    protected function roles(): array
    {
        return AdminRole::values();
    }

    protected function applyRole(string $role): ServiceResponse
    {
        return $this->accounts()->changeRole($this->target(), AdminRole::from($role));
    }

    public function invite(): void
    {
        $this->validate([
            'inviteEmail' => ['required', 'email', 'max:255'],
            'inviteRole' => ['required', Rule::in($this->roles())],
        ]);

        if ($this->toastResponse($this->accounts()->invite($this->inviteEmail, AdminRole::from($this->inviteRole)))) {
            $this->reset('inviting', 'inviteEmail', 'inviteRole');
        }
    }

    public function resetTwoFactor(): void
    {
        $this->toastResponse($this->accounts()->resetTwoFactor($this->target()));
    }

    protected function confirmations(): array
    {
        return parent::confirmations() + [
            'resetTwoFactor' => ['title' => __('Reset two-factor'), 'message' => __('Remove two-factor authentication? Only do this if you are sure who is asking.')],
        ];
    }
}
