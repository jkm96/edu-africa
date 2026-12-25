<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Services\User\UserService;
use App\Utils\Enums\UserRole;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class Users extends AdminComponent
{
    use WithPagination;

    protected string $ability = 'manage-users';

    #[Url]
    public string $search = '';

    #[Url]
    public string $role = '';

    public bool $inviting = false;

    public string $inviteEmail = '';

    public string $inviteRole = 'moderator';

    #[Locked]
    public ?int $userId = null;

    public bool $managing = false;

    public string $newRole = '';

    public string $tokenName = '';

    public int|string $tokenDays = 90;

    /** Shown once, right after it is made. */
    #[Locked]
    public string $token = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'role'], true)) {
            $this->resetPage();
        }

        if ($property === 'managing' && ! $this->managing) {
            $this->reset('token', 'userId');
        }
    }

    public function invite(UserService $users): void
    {
        $this->validate([
            'inviteEmail' => ['required', 'email', 'max:255'],
            'inviteRole' => ['required', Rule::in(['moderator', 'admin'])],
        ]);

        if ($this->toastResponse($users->invite($this->inviteEmail, UserRole::from($this->inviteRole)))) {
            $this->reset('inviting', 'inviteEmail', 'inviteRole');
        }
    }

    public function manage(int $id): void
    {
        $user = User::findOrFail($id);
        $this->reset('token', 'tokenName', 'tokenDays');
        $this->resetErrorBag();
        $this->userId = $user->id;
        $this->newRole = $user->role->value;
        $this->managing = true;
    }

    public function changeRole(UserService $users): void
    {
        $this->validate(['newRole' => ['required', Rule::enum(UserRole::class)]]);
        $this->toastResponse($users->changeRole($this->target(), UserRole::from($this->newRole)));
    }

    public function setDisabled(bool $disabled, UserService $users): void
    {
        $this->toastResponse($users->setDisabled($this->target(), $disabled));
    }

    public function resetTwoFactor(UserService $users): void
    {
        $this->toastResponse($users->resetTwoFactor($this->target()));
    }

    public function issueToken(UserService $users): void
    {
        $this->validate([
            'tokenName' => ['required', 'string', 'max:100'],
            'tokenDays' => ['required', 'integer', 'between:1,365'],
        ]);

        $response = $users->issueToken($this->target(), $this->tokenName, (int) $this->tokenDays);

        if ($this->toastOnFailure($response)) {
            $this->token = $response->data;
        }
    }

    public function revokeTokens(UserService $users): void
    {
        $this->toastResponse($users->revokeTokens($this->target()));
        $this->reset('token');
    }

    private function target(): User
    {
        return User::findOrFail($this->userId);
    }

    public function render(UserService $users)
    {
        return view('livewire.admin.users', [
            'users' => $users->index($this->search ?: null, $this->role ?: null)->data,
            'target' => $this->userId ? User::withCount('tokens')->find($this->userId) : null,
            'roles' => collect(UserRole::values())->mapWithKeys(fn ($role) => [$role => __("panel.role.{$role}")])->all(),
        ])->title(__('Users'));
    }
}
