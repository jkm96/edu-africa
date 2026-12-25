<?php

namespace App\Services\User;

use App\Exceptions\ApiException;
use App\Models\User;
use App\Notifications\StaffInvitation;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Enums\UserRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Accounts, roles and API tokens. The caller checks who may do this.
 */
class UserService extends BaseService
{
    /** data: LengthAwarePaginator<User> */
    public function index(?string $search, ?string $role): ServiceResponse
    {
        return $this->execute(fn () => User::query()
            ->withCount('tokens', 'submissions')
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('email', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->when($role, fn ($query) => $query->where('role', $role))
            ->orderBy('email')
            ->paginate(25), __('Unable to retrieve users'));
    }

    /**
     * Changing a role signs the user out and revokes their tokens. New staff are sent an invitation. data: User
     */
    public function changeRole(User $user, UserRole $role): ServiceResponse
    {
        return $this->execute(function () use ($user, $role) {
            $user = $this->update($user, function (User $user) use ($role) {
                if ($user->role === $role) {
                    return;
                }

                $user->role = $role;
                $user->signOutEverywhere();
            });

            if ($user->isStaff() && $user->password_set_at === null) {
                $user->notify(new StaffInvitation);
            }

            return $user;
        }, __('Unable to change the role'), __('Role changed'));
    }

    /** data: User */
    public function setDisabled(User $user, bool $disabled): ServiceResponse
    {
        return $this->execute(fn () => $this->update($user, function (User $user) use ($disabled) {
            $user->disabled_at = $disabled ? now() : null;
            $user->signOutEverywhere();
        }), __('Unable to change the account'), $disabled ? __('Account disabled') : __('Account enabled'));
    }

    /**
     * Create or promote a staff member, and email them a link to set a password. data: User
     */
    public function invite(string $email, UserRole $role): ServiceResponse
    {
        return $this->execute(function () use ($email, $role) {
            if (! $role->isStaff()) {
                throw new ApiException(422, __('Only moderators and admins are invited. Contributors sign in by email.'));
            }

            $user = $this->findOrCreate($email);

            if ($user->isDisabled()) {
                throw ApiException::conflict(__('This account is disabled. Enable it first.'));
            }

            if ($user->role === $role && $user->password_set_at !== null) {
                throw ApiException::conflict(__('This person already has that role.'));
            }

            // Also resends an invitation that was lost.
            $result = $this->changeRole($user, $role);

            return $result->succeeded() ? $this->success($result->data, __('Invitation sent')) : $result;
        }, __('Unable to send the invitation'));
    }

    /**
     * data: string, the token, which cannot be shown again
     *
     * @param  list<string>|null  $abilities  null for everything the role allows
     */
    public function issueToken(User $user, string $name, int $days, ?array $abilities = null): ServiceResponse
    {
        return $this->execute(function () use ($user, $name, $days, $abilities) {
            $abilities ??= $user->role->abilities();

            if ($user->isDisabled()) {
                throw ApiException::conflict(__('This account is disabled. Enable it first.'));
            }

            if ($days < 1 || $days > 365) {
                throw new ApiException(422, __('Days must be between 1 and 365.'));
            }

            if ($unknown = array_diff($abilities, $user->role->abilities())) {
                throw new ApiException(422, __('The :role role does not allow: :abilities', [
                    'role' => $user->role->value, 'abilities' => implode(', ', $unknown),
                ]));
            }

            return $user->createToken($name, $abilities, now()->addDays($days))->plainTextToken;
        }, __('Unable to issue the token'), __('Token issued'));
    }

    /** data: int, how many were revoked */
    public function revokeTokens(User $user): ServiceResponse
    {
        return $this->execute(fn () => $user->tokens()->delete(), __('Unable to revoke the tokens'), __('Tokens revoked'));
    }

    /**
     * For a lost phone. The user sets up two-factor again after the next sign-in. data: User
     */
    public function resetTwoFactor(User $user): ServiceResponse
    {
        return $this->execute(fn () => $this->update($user, function (User $user) {
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ]);
            $user->signOutEverywhere();
        }), __('Unable to reset two-factor authentication'), __('Two-factor authentication was reset'));
    }

    public function findOrCreate(string $email): User
    {
        $email = Str::lower(trim($email));

        return User::firstOrCreate(['email' => $email], [
            'name' => Str::before($email, '@'),
            'password' => Str::random(40),
        ]);
    }

    /**
     * Apply a change, unless it would leave nobody able to manage users.
     */
    private function update(User $user, callable $change): User
    {
        return DB::transaction(function () use ($user, $change) {
            // Locking every admin stops two admins from removing each other at the same moment.
            $admins = User::where('role', UserRole::ADMIN)->whereNull('disabled_at')->lockForUpdate()->pluck('id');
            $user = User::lockForUpdate()->findOrFail($user->id);

            $change($user);

            $staysAdmin = $user->role === UserRole::ADMIN && ! $user->isDisabled();

            if ($admins->contains($user->id) && ! $staysAdmin && $admins->count() === 1) {
                throw ApiException::conflict(__('This is the last admin. Appoint another one first.'));
            }

            $user->save();

            return $user;
        });
    }
}
