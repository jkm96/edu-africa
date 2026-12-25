<?php

namespace App\Console\Commands;

use App\Services\Admin\AdminService;
use Illuminate\Console\Command;

class ResetTwoFactor extends Command
{
    protected $signature = 'admin:reset-two-factor {email}';

    protected $description = 'Remove two-factor authentication from an account whose phone was lost';

    public function handle(AdminService $admins): int
    {
        $admin = $admins->find((string) $this->argument('email')) ?? $this->fail('Staff account not found.');

        $result = $admins->resetTwoFactor($admin);
        $result->failed() && $this->fail($result->message);
        $this->info($result->message.'.');

        return self::SUCCESS;
    }
}
