<?php

namespace App\Console\Commands;

use App\Services\User\UserService;
use App\Utils\Enums\UserRole;
use Illuminate\Console\Command;

class InviteStaff extends Command
{
    protected $signature = 'admin:invite {email} {--role=moderator : moderator or admin}';

    protected $description = 'Invite a moderator or admin to the admin panel by email';

    public function handle(UserService $users): int
    {
        $role = UserRole::tryFrom((string) $this->option('role'));

        if (! filter_var($this->argument('email'), FILTER_VALIDATE_EMAIL) || ! $role?->isStaff()) {
            $this->fail('Give a valid email address, and moderator or admin as the role.');
        }

        $result = $users->invite($this->argument('email'), $role);
        $result->failed() && $this->fail($result->message);

        $this->info("{$result->message}. The email is sent by the queue worker.");

        return self::SUCCESS;
    }
}
