<?php

namespace App\Services\User;

use App\Models\Submission;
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

    /**
     * Everyone who sent a submission, last sender first. Staff are left out.
     *
     * data: LengthAwarePaginator, each with email, role (null without an account), last_sent and counts
     */
    public function senders(?string $search): ServiceResponse
    {
        // The same person before and after creating an account.
        $email = 'coalesce(users.email, submissions.submitter_email)';
        $query = Submission::query()->toBase()
            ->leftJoin('users', 'users.id', '=', 'submissions.user_id')
            ->whereNull('submissions.admin_id')
            ->whereRaw("{$email} is not null")
            ->when($search, fn ($query) => $query->whereRaw("{$email} like ?", ["%{$search}%"]))
            ->selectRaw("{$email} as email, max(users.role) as role, max(submissions.created_at) as last_sent, count(*) as total")
            ->groupByRaw($email)
            ->orderByDesc('last_sent')->orderBy('email');

        foreach (['unverified', 'pending', 'approved', 'rejected'] as $status) {
            $query->selectRaw("sum(case when submissions.status = '{$status}' then 1 else 0 end) as {$status}");
        }

        return $this->execute(fn () => $query->paginate(25), __('Unable to retrieve senders'));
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
