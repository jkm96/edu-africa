<?php

namespace App\Jobs;

use App\Mail\BatchReviewed;
use App\Models\Admin;
use App\Models\Submission;
use App\Services\Submission\SubmissionReviewer;
use App\Utils\Enums\SubmissionStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Works through a batch 100 at a time, newest first, so that reverting undoes
 * later edits before earlier ones. Safe to retry: finished items are skipped.
 */
class ProcessSubmissionBatch implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  'approve'|'reject'|'revert'  $action
     */
    public function __construct(
        public string $batchId,
        public string $action,
        public Admin $reviewer,
        public ?string $reason = null,
        public ?int $beforeId = null,
    ) {}

    public function handle(SubmissionReviewer $reviewer): void
    {
        $submissions = self::targets($this->batchId, $this->action)
            ->when($this->beforeId, fn ($query) => $query->where('id', '<', $this->beforeId))
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        foreach ($submissions as $submission) {
            $result = $reviewer->attempt($submission, 'done', fn () => match ($this->action) {
                'approve' => $reviewer->approve($submission, $this->reviewer),
                'reject' => $reviewer->reject($submission, $this->reviewer, $this->reason),
                'revert' => $reviewer->revert($submission, $this->reviewer),
            });

            if ($result['outcome'] === 'failed') {
                $submission->refresh()->update(['last_error' => mb_substr($result['reason'], 0, 500)]);
            }
        }

        if ($submissions->count() === 100) {
            self::dispatch($this->batchId, $this->action, $this->reviewer, $this->reason, $submissions->last()->id);

            return;
        }

        $this->notifySubmitter();
    }

    /**
     * One summary for the whole import.
     */
    private function notifySubmitter(): void
    {
        $submission = Submission::where('batch_id', $this->batchId)->first();
        $address = $submission?->senderEmail();

        if ($address === null || $submission->admin_id === $this->reviewer->id || $this->action === 'revert') {
            return;
        }

        $counts = Submission::where('batch_id', $this->batchId)->selectRaw('status, count(*) as total')
            ->groupBy('status')->toBase()->pluck('total', 'status')->map(fn ($total) => (int) $total)->all();

        Mail::to($address)->queue(new BatchReviewed($this->batchId, $counts, $submission->admin_id !== null));
    }

    /**
     * Approving a batch never includes flagged or unchecked submissions.
     */
    public static function targets(string $batchId, string $action)
    {
        return Submission::where('batch_id', $batchId)
            ->where('status', $action === 'revert' ? SubmissionStatus::APPROVED : SubmissionStatus::PENDING)
            ->when($action === 'approve', fn ($query) => $query->clean());
    }
}
