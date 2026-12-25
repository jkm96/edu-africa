<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ConfirmsActions;
use App\Models\Admin;
use App\Models\User;
use App\Services\Account\AccountService;
use App\Support\ServiceResponse;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * The two tabs of the Users page: Team and Contributors.
 */
abstract class AccountsComponent extends AdminComponent
{
    use ConfirmsActions, WithPagination;

    protected string $ability = 'manage-users';

    #[Url]
    public string $search = '';

    #[Url]
    public string $role = '';

    #[Locked]
    public ?int $accountId = null;

    public bool $managing = false;

    public string $newRole = '';

    public string $tokenName = '';

    public int|string $tokenDays = 90;

    /** Shown once, right after it is made. */
    #[Locked]
    public string $token = '';

    abstract protected function accounts(): AccountService;

    abstract protected function target(): User|Admin;

    abstract protected function applyRole(string $role): ServiceResponse;

    /**
     * @return list<string>
     */
    abstract protected function roles(): array;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'role'], true)) {
            $this->resetPage();
        }

        if ($property === 'managing' && ! $this->managing) {
            $this->reset('token', 'accountId');
        }
    }

    public function manage(int $id): void
    {
        $this->reset('token', 'tokenName', 'tokenDays');
        $this->resetErrorBag();
        $this->accountId = $id;
        $this->newRole = $this->target()->role->value;
        $this->managing = true;
    }

    public function changeRole(): void
    {
        $this->validate(['newRole' => ['required', Rule::in($this->roles())]]);
        $this->toastResponse($this->applyRole($this->newRole));
    }

    public function setDisabled(bool $disabled): void
    {
        $this->toastResponse($this->accounts()->setDisabled($this->target(), $disabled));
    }

    public function issueToken(): void
    {
        $this->validate([
            'tokenName' => ['required', 'string', 'max:100'],
            'tokenDays' => ['required', 'integer', 'between:1,365'],
        ]);

        $response = $this->accounts()->issueToken($this->target(), $this->tokenName, (int) $this->tokenDays);

        if ($this->toastOnFailure($response)) {
            $this->token = $response->data;
        }
    }

    public function revokeTokens(): void
    {
        $this->toastResponse($this->accounts()->revokeTokens($this->target()));
        $this->reset('token');
    }

    /**
     * @return array<string, array{title: string, message: string}>
     */
    protected function confirmations(): array
    {
        return [
            'revokeTokens' => ['title' => __('Revoke all tokens'), 'message' => __('Revoke all API tokens of this person?')],
            'setDisabled' => ['title' => __('Disable account'), 'message' => __('Disable this account? The person is signed out at once.')],
        ];
    }

    public function render()
    {
        return view('livewire.admin.accounts', [
            'accounts' => $this->accounts()->index($this->search ?: null, $this->role ?: null)->data,
            'target' => $this->accountId ? $this->target()->loadCount('tokens') : null,
            'roles' => collect($this->roles())->mapWithKeys(fn ($role) => [$role => __("panel.role.{$role}")])->all(),
            'isTeam' => $this instanceof Team,
        ])->title(__('Users'));
    }
}
