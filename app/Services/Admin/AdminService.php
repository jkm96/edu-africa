<?php

namespace App\Services\Admin;

use App\Exceptions\ApiException;
use App\Models\Admin;
use App\Models\User;
use App\Notifications\StaffInvitation;
use App\Services\Account\AccountService;
use App\Support\ServiceResponse;
use App\Utils\Enums\AdminRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Moderators and admins.
 */
class AdminService extends AccountService
{
    protected function model(): string
    {
        return Admin::class;
    }

    /** data: Admin */
    public function changeRole(Admin $admin, AdminRole $role): ServiceResponse
    {
        return $this->assignRole($admin, $role);
    }

    /**
     * Create a staff account and email a link to set its password. Repeat it if the email was lost.
     *
     * data: Admin
     */
    public function invite(string $email, AdminRole $role): ServiceResponse
    {
        return $this->execute(function () use ($email, $role) {
            $email = Str::lower(trim($email));
            $admin = Admin::firstOrNew(['email' => $email], [
                'name' => Str::before($email, '@'),
                'password' => Str::random(40),
            ]);

            if ($admin->isDisabled()) {
                throw ApiException::conflict(__('This account is disabled. Enable it first.'));
            }

            if ($admin->password_set_at !== null) {
                throw ApiException::conflict(__('This person already has a staff account.'));
            }

            if ($admin->exists) {
                $changed = $this->changeRole($admin, $role);

                if ($changed->failed()) {
                    return $changed;
                }

                $admin = $changed->data;
            } else {
                $admin->forceFill(['role' => $role])->save();
            }

            $admin->notify(new StaffInvitation);

            return $admin;
        }, __('Unable to send the invitation'), __('Invitation sent'));
    }

    /**
     * For a lost phone. The person sets up two-factor again after the next sign-in. data: Admin
     */
    public function resetTwoFactor(Admin $admin): ServiceResponse
    {
        return $this->execute(fn () => $this->update($admin, function (Admin $admin) {
            $admin->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ]);
            $admin->signOutEverywhere();
        }), __('Unable to reset two-factor authentication'), __('Two-factor authentication was reset'));
    }

    /**
     * Apply a change, unless it would leave nobody able to manage users.
     */
    protected function update(User|Admin $account, callable $change): User|Admin
    {
        return DB::transaction(function () use ($account, $change) {
            // Locking every admin stops two admins from removing each other at the same moment.
            $admins = Admin::where('role', AdminRole::ADMIN)->whereNull('disabled_at')->lockForUpdate()->pluck('id');
            $account = parent::update($account, $change);
            $staysAdmin = $account->role === AdminRole::ADMIN && ! $account->isDisabled();

            if ($admins->contains($account->id) && ! $staysAdmin && $admins->count() === 1) {
                throw ApiException::conflict(__('This is the last admin. Appoint another one first.'));
            }

            return $account;
        });
    }
}
