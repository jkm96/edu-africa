<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Services\Admin\AdminService;
use App\Services\User\UserService;
use App\Utils\Enums\AdminRole;
use App\Utils\Enums\UserRole;
use Illuminate\Console\Command;

class IssueApiToken extends Command
{
    use FindsAccounts;

    protected $signature = 'api:token
        {email : Owner of the token; created if new}
        {--role= : Set the role: contributor, partner, moderator or admin}
        {--abilities= : Comma-separated subset of the role\'s abilities}
        {--days=90 : Days until the token expires, at most 365}';

    protected $description = 'Issue an API token';

    public function handle(UserService $users, AdminService $admins): int
    {
        $email = (string) $this->argument('email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('Invalid email address.');
        }

        $role = $this->roleOption();
        $account = $this->findAccount($role);

        if ($role instanceof AdminRole) {
            // New staff also get an invitation to the admin panel.
            $result = $account instanceof Admin ? $admins->changeRole($account, $role) : $admins->invite($email, $role);
            $result->failed() && $this->fail($result->message);
            $account = $result->data;
        } elseif ($role instanceof UserRole) {
            $result = $users->changeRole($users->findOrCreate($email), $role);
            $result->failed() && $this->fail($result->message);
            $account = $result->data;
        }

        $account ??= $users->findOrCreate($email);
        $days = (int) $this->option('days');
        $abilities = $this->option('abilities');
        $result = ($account instanceof Admin ? $admins : $users)
            ->issueToken($account, 'cli', $days, $abilities ? explode(',', $abilities) : null);
        $result->failed() && $this->fail($result->message);

        $this->info("Token for {$account->email} ({$account->role->value}), valid for {$days} days. It is shown only once:");
        $this->line($result->data);

        return self::SUCCESS;
    }
}
