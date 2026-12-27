<?php

namespace App\Console\Commands;

use App\Services\Account\ErasureService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ErasePersonalData extends Command
{
    protected $signature = 'privacy:erase
        {email : Address of the person who asked}
        {--force : Do not ask for confirmation}';

    protected $description = 'Erase a contributor: the account, and the link between the person and their submissions';

    public function handle(ErasureService $erasure): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (! $this->option('force') && ! $this->confirm("Erase the contributor {$email}? This cannot be undone.")) {
            $this->info('Nothing was erased.');

            return self::SUCCESS;
        }

        $result = $erasure->erase($email);
        $result->failed() && $this->fail($result->message);

        ['account' => $account, 'deleted' => $deleted, 'detached' => $detached] = $result->data;
        $this->info(($account ? 'Account deleted' : 'No contributor account')
            .", {$deleted} unconfirmed submission(s) deleted, {$detached} submission(s) no longer linked to the person.");

        $search = $erasure->remaining($email);
        $search->failed() && $this->fail($search->message);
        $places = $search->data;

        foreach ($places as $place) {
            $this->warn("Still found in: {$place}");
        }

        $places && $this->warn('These need your own decision. Backups and exported files are not checked.');

        return self::SUCCESS;
    }
}
