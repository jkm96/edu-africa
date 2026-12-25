<?php

namespace App\Services\Submission;

use App\Models\Submission;
use App\Models\User;
use App\Support\BaseService;
use App\Support\ServiceResponse;

class SubmissionService extends BaseService implements SubmissionServiceInterface
{
    public function __construct(private SubmissionReviewer $reviewer) {}

    public function index(array $filters): ServiceResponse
    {
        return $this->execute(fn () => Submission::with('user')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['batch_id'] ?? null, fn ($query, $batch) => $query->where('batch_id', $batch))
            ->when(isset($filters['flagged']), fn ($query) => $filters['flagged']
                ? $query->whereNotNull('flags')
                : $query->clean())
            ->orderByDesc('id')
            ->paginate($filters['page_size'] ?? 10, ['*'], 'page', $filters['page_number'] ?? 1),
            __('Unable to retrieve submissions'),
            __('Submissions retrieved successfully')
        );
    }

    public function review(Submission $submission, string $action, User $reviewer, ?string $reason = null): ServiceResponse
    {
        return $this->execute(function () use ($submission, $action, $reviewer, $reason) {
            $submission = match ($action) {
                'approve' => $this->reviewer->approve($submission, $reviewer),
                'reject' => $this->reviewer->reject($submission, $reviewer, (string) $reason),
                'revert' => $this->reviewer->revert($submission, $reviewer),
            };

            return $this->success($submission, __("Submission {$submission->status->value}"));
        }, __('Unable to review the submission'));
    }
}
