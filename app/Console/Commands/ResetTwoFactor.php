<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\User\UserService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ResetTwoFactor extends Command
{
    protected $signature = 'admin:reset-two-factor {email}';

    protected $description = 'Remove two-factor authentication from an account whose phone was lost';

    public function handle(UserService $users): int
    {
        $user = User::where('email', Str::lower($this->argument('email')))->first() ?? $this->fail('User not found.');

        $result = $users->resetTwoFactor($user);
        $result->failed() && $this->fail($result->message);
        $this->info($result->message.'.');

        return self::SUCCESS;
    }
}
