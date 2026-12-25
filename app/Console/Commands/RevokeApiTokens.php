<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RevokeApiTokens extends Command
{
    use FindsAccounts;

    protected $signature = 'api:revoke
        {email : Owner of the tokens}
        {--role= : Needed only if the address has a contributor account and a staff account}';

    protected $description = 'Revoke all API tokens of an account';

    public function handle(): int
    {
        $account = $this->findAccount($this->roleOption()) ?? $this->fail('Account not found.');

        $this->info($account->tokens()->delete().' token(s) revoked.');

        return self::SUCCESS;
    }
}
