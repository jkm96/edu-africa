<?php

namespace App\Services\Account;

use App\Exceptions\ApiException;
use App\Models\Admin;
use App\Models\User;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Enums\AdminRole;
use App\Utils\Enums\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * What contributor and staff accounts have in common. The caller checks who may do this.
 */
abstract class AccountService extends BaseService
{
    /**
     * @return class-string<User>|class-string<Admin>
     */
    abstract protected function model(): string;

    /** data: LengthAwarePaginator<User|Admin> */
    public function index(?string $search, ?string $role): ServiceResponse
    {
        return $this->execute(fn () => $this->model()::query()
            ->withCount('tokens', 'submissions')
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('email', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->when($role, fn ($query) => $query->where('role', $role))
            ->orderBy('email')
            ->paginate(25), __('Unable to retrieve users'));
    }

    public function find(string $email): User|Admin|null
    {
        return $this->model()::where('email', Str::lower(trim($email)))->first();
    }

    /** data: User|Admin */
    public function setDisabled(User|Admin $account, bool $disabled): ServiceResponse
    {
        return $this->execute(fn () => $this->update($account, function (User|Admin $account) use ($disabled) {
            $account->disabled_at = $disabled ? now() : null;
            $account->signOutEverywhere();
        }), __('Unable to change the account'), $disabled ? __('Account disabled') : __('Account enabled'));
    }

    /**
     * data: string, the token, which cannot be shown again
     *
     * @param  list<string>|null  $abilities  null for everything the role allows
     */
    public function issueToken(User|Admin $account, string $name, int $days, ?array $abilities = null): ServiceResponse
    {
        return $this->execute(function () use ($account, $name, $days, $abilities) {
            $abilities ??= $account->role->abilities();

            if ($account->isDisabled()) {
                throw ApiException::conflict(__('This account is disabled. Enable it first.'));
            }

            if ($days < 1 || $days > 365) {
                throw new ApiException(422, __('Days must be between 1 and 365.'));
            }

            if ($unknown = array_diff($abilities, $account->role->abilities())) {
                throw new ApiException(422, __('The :role role does not allow: :abilities', [
                    'role' => $account->role->value, 'abilities' => implode(', ', $unknown),
                ]));
            }

            return $account->createToken($name, $abilities, now()->addDays($days))->plainTextToken;
        }, __('Unable to issue the token'), __('Token issued'));
    }

    /** data: int, how many were revoked */
    public function revokeTokens(User|Admin $account): ServiceResponse
    {
        return $this->execute(fn () => $account->tokens()->delete(), __('Unable to revoke the tokens'), __('Tokens revoked'));
    }

    /**
     * Changing a role signs the person out and revokes their tokens. data: User|Admin
     */
    protected function assignRole(User|Admin $account, UserRole|AdminRole $role): ServiceResponse
    {
        return $this->execute(fn () => $this->update($account, function (User|Admin $account) use ($role) {
            if ($account->role !== $role) {
                $account->forceFill(['role' => $role]);
                $account->signOutEverywhere();
            }
        }), __('Unable to change the role'), __('Role changed'));
    }

    protected function update(User|Admin $account, callable $change): User|Admin
    {
        return DB::transaction(function () use ($account, $change) {
            $account = $this->model()::lockForUpdate()->findOrFail($account->id);
            $change($account);
            $account->save();

            return $account;
        });
    }
}
