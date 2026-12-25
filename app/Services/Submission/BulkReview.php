<?php

namespace App\Services\Submission;

use App\Jobs\ProcessSubmissionBatch;
use App\Mail\SubmissionReviewed;
use App\Models\Admin;
use App\Models\Submission;
use App\Models\User;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Enums\SubmissionStatus;
use Illuminate\Support\Str;

/**
 * Reviews many submissions at once: a list right away, or a whole import in the background.
 */
class BulkReview extends BaseService
{
    public function __construct(private SubmissionReviewer $reviewer) {}

    /**
     * Each submission succeeds or fails on its own.
     *
     * data: array{summary: array<string, int>, results: list<array{reference: string, outcome: string, reason: ?string}>}
     *
     * @param  list<string>  $references
     * @param  'approve'|'reject'  $action
     */
    public function references(
        array $references,
        string $action,
        Admin $reviewer,
        ?string $reason = null,
        bool $includeFlagged = false,
        bool $dryRun = false,
    ): ServiceResponse {
        return $this->execute(function () use ($references, $action, $reviewer, $reason, $includeFlagged, $dryRun) {
            $submissions = Submission::whereIn('reference', $references)->get()
                ->keyBy(fn (Submission $submission) => Str::lower($submission->reference));

            $results = array_map(function (string $reference) use ($submissions, $action, $reviewer, $reason, $includeFlagged, $dryRun) {
                $submission = $submissions->get(Str::lower($reference));

                if ($submission === null) {
                    return ['reference' => $reference, 'outcome' => 'failed', 'reason' => __('Submission not found')];
                }

                return $action === 'reject'
                    ? $this->rejectOne($submission, $reviewer, (string) $reason, $dryRun)
                    : $this->approveOne($submission, $reviewer, $includeFlagged, $dryRun);
            }, $references);

            return $this->success(
                ['summary' => array_count_values(array_column($results, 'outcome')), 'results' => $results],
                $dryRun ? __('Dry run: nothing was changed') : __('Review finished')
            );
        }, __('Unable to review the submissions'));
    }

    /**
     * Queue an action for a whole batch. data: array{batch_id: string}
     *
     * @param  'approve'|'reject'|'revert'  $action
     */
    public function batch(string $batchId, string $action, Admin $reviewer, ?string $reason = null): ServiceResponse
    {
        return $this->execute(function () use ($batchId, $action, $reviewer, $reason) {
            $this->ensureBatchExists($batchId);
            ProcessSubmissionBatch::dispatch($batchId, $action, $reviewer, $reason);

            return ['batch_id' => $batchId];
        }, __('Unable to process the batch'), __('The batch is being processed'));
    }

    /**
     * data: array{would_process: int, would_skip: int}
     *
     * @param  'approve'|'reject'|'revert'  $action
     */
    public function previewBatch(string $batchId, string $action): ServiceResponse
    {
        return $this->execute(function () use ($batchId, $action) {
            $this->ensureBatchExists($batchId);

            $from = $action === 'revert' ? SubmissionStatus::APPROVED : SubmissionStatus::PENDING;
            $matching = ProcessSubmissionBatch::targets($batchId, $action)->count();
            $total = Submission::where('batch_id', $batchId)->where('status', $from)->count();

            return ['would_process' => $matching, 'would_skip' => $total - $matching];
        }, __('Unable to preview the batch'), __('Dry run: nothing was changed'));
    }

    /**
     * data: array{batch_id: string, counts: array<string, int>, flagged: int, failed: Collection}
     */
    public function progress(string $batchId): ServiceResponse
    {
        return $this->execute(function () use ($batchId) {
            $this->ensureBatchExists($batchId);

            return [
                'batch_id' => $batchId,
                'counts' => Submission::where('batch_id', $batchId)
                    ->selectRaw('status, count(*) as total')
                    ->groupBy('status')
                    ->toBase()
                    ->pluck('total', 'status'),
                'flagged' => Submission::where('batch_id', $batchId)
                    ->where('status', SubmissionStatus::PENDING)->whereNotNull('flags')->count(),
                'failed' => Submission::where('batch_id', $batchId)->whereNotNull('last_error')
                    ->orderBy('id')->limit(100)->get(['reference', 'last_error']),
            ];
        }, __('Unable to retrieve the batch'), __('Batch retrieved successfully'));
    }

    /**
     * Imports, newest first. data: LengthAwarePaginator with batch_id, user_id, admin_id, sent_at and counts by status
     */
    public function batches(User|Admin|null $owner = null): ServiceResponse
    {
        return $this->execute(function () use ($owner) {
            $count = fn (SubmissionStatus $status) => "sum(case when status = '{$status->value}' then 1 else 0 end) as {$status->value}";

            return Submission::query()
                ->whereNotNull('batch_id')
                ->when($owner, fn ($query) => $query->where($owner instanceof Admin ? 'admin_id' : 'user_id', $owner->id))
                ->selectRaw('batch_id, max(user_id) as user_id, max(admin_id) as admin_id, min(created_at) as sent_at, count(*) as total, '.implode(', ', array_map($count, [
                    SubmissionStatus::PENDING, SubmissionStatus::APPROVED, SubmissionStatus::REJECTED,
                ])).', sum(case when last_error is null then 0 else 1 end) as failed')
                ->with('user', 'admin')
                ->groupBy('batch_id')
                ->orderByDesc('batch_id')
                ->paginate(20);
        }, __('Unable to retrieve the imports'));
    }

    private function approveOne(Submission $submission, Admin $reviewer, bool $includeFlagged, bool $dryRun): array
    {
        if ($skipped = $this->skipFinished($submission)) {
            return $skipped;
        }

        if ($submission->needsAttention() && ! $includeFlagged) {
            return [
                'reference' => $submission->reference,
                'outcome' => 'skipped',
                'reason' => $submission->flags
                    ? __('Flagged: :flags', ['flags' => implode(', ', $submission->flags)])
                    : __('Not checked yet'),
            ];
        }

        return $this->reviewer->attempt($submission, $dryRun ? 'would_approve' : 'approved', fn () => $dryRun
            ? $this->reviewer->validate($submission)
            : SubmissionReviewed::deliver($this->reviewer->approve($submission, $reviewer), $reviewer));
    }

    private function rejectOne(Submission $submission, Admin $reviewer, string $reason, bool $dryRun): array
    {
        if ($skipped = $this->skipFinished($submission)) {
            return $skipped;
        }

        return $this->reviewer->attempt($submission, $dryRun ? 'would_reject' : 'rejected', fn () => $dryRun
            ?: SubmissionReviewed::deliver($this->reviewer->reject($submission, $reviewer, $reason), $reviewer));
    }

    private function skipFinished(Submission $submission): ?array
    {
        return $submission->status === SubmissionStatus::PENDING ? null : [
            'reference' => $submission->reference,
            'outcome' => 'skipped',
            'reason' => __('Already :status', ['status' => $submission->status->value]),
        ];
    }

    private function ensureBatchExists(string $batchId): void
    {
        Submission::where('batch_id', $batchId)->firstOrFail();
    }
}
