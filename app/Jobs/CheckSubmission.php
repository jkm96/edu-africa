<?php

namespace App\Jobs;

use App\Models\Submission;
use App\Services\Submission\SubmissionChecker;
use App\Services\Submission\SubmissionReviewer;
use App\Utils\Enums\SubmissionKind;
use App\Utils\Enums\SubmissionStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckSubmission implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Submission $submission) {}

    public function handle(SubmissionChecker $checker, SubmissionReviewer $reviewer): void
    {
        $submission = $this->submission;

        if ($submission->status !== SubmissionStatus::PENDING) {
            return;
        }

        $submission->update([
            'flags' => $checker->flags($submission) ?: null,
            'checked_at' => now(),
        ]);

        $isTrusted = $submission->admin_id !== null
            || in_array('import', $submission->user?->role->abilities() ?? [], true);

        if (! $isTrusted || $submission->kind !== SubmissionKind::CREATE || $submission->original_payload !== null || $submission->needsAttention()) {
            return;
        }

        $result = $reviewer->attempt($submission, 'approved', fn () => $reviewer->approve($submission, null));

        if ($result['outcome'] === 'failed') {
            $submission->refresh()->update(['last_error' => mb_substr($result['reason'], 0, 500)]);
        }
    }
}
