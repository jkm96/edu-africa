<?php

namespace App\Console\Commands;

use App\Models\SignInLink;
use App\Models\Submission;
use App\Utils\Enums\SubmissionStatus;
use Illuminate\Console\Command;

class PruneSubmissions extends Command
{
    protected $signature = 'submissions:prune';

    protected $description = 'Delete submissions that were never confirmed and forget old IP hashes';

    public function handle(): int
    {
        $deleted = Submission::where('status', SubmissionStatus::UNVERIFIED)
            ->where('created_at', '<', now()->subDays(7))
            ->delete();

        $cleared = Submission::whereNotNull('ip_hash')
            ->where('created_at', '<', now()->subDays(30))
            ->update(['ip_hash' => null]);

        SignInLink::where('expires_at', '<', now())->delete();

        $this->info("{$deleted} deleted, {$cleared} IP hashes cleared.");

        return self::SUCCESS;
    }
}
