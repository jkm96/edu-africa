<?php

namespace App\Console\Commands;

use App\Services\User\UserService;
use App\Utils\Enums\UserRole;
use Illuminate\Console\Command;

class IssueApiToken extends Command
{
    protected $signature = 'api:token
        {email : Owner of the token; created if new}
        {--role= : Set the role: contributor, partner, moderator or admin}
        {--abilities= : Comma-separated subset of the role\'s abilities}
        {--days=90 : Days until the token expires, at most 365}';

    protected $description = 'Issue an API token';

    public function handle(UserService $users): int
    {
        if (! filter_var($this->argument('email'), FILTER_VALIDATE_EMAIL)) {
            $this->fail('Invalid email address.');
        }

        $role = $this->option('role') === null ? null : UserRole::tryFrom($this->option('role'));

        if ($this->option('role') !== null && $role === null) {
            $this->fail('Unknown role. Use one of: '.implode(', ', UserRole::values()));
        }

        $user = $users->findOrCreate($this->argument('email'));

        if ($role !== null) {
            $changed = $users->changeRole($user, $role);
            $changed->failed() && $this->fail($changed->message);
            $user = $changed->data;
        }

        $days = (int) $this->option('days');
        $abilities = $this->option('abilities');
        $result = $users->issueToken($user, 'cli', $days, $abilities ? explode(',', $abilities) : null);
        $result->failed() && $this->fail($result->message);

        $this->info("Token for {$user->email} ({$user->role->value}), valid for {$days} days. It is shown only once:");
        $this->line($result->data);

        return self::SUCCESS;
    }
}
