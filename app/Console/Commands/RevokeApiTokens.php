<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class RevokeApiTokens extends Command
{
    protected $signature = 'api:revoke {email : Owner of the tokens}';

    protected $description = 'Revoke all API tokens of a user';

    public function handle(): int
    {
        $user = User::where('email', Str::lower($this->argument('email')))->first();

        if ($user === null) {
            return $this->fail('User not found.');
        }

        $this->info($user->tokens()->delete().' token(s) revoked.');

        return self::SUCCESS;
    }
}
