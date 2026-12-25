<?php

namespace App\Services\Submission;

use App\Mail\SubmissionReviewed;
use App\Models\Admin;
use App\Models\Submission;
use App\Support\BaseService;
use App\Support\ServiceResponse;

class SubmissionService extends BaseService implements SubmissionServiceInterface
{
    public function __construct(private SubmissionReviewer $reviewer) {}

    public function index(array $filters): ServiceResponse
    {
        return $this->execute(fn () => Submission::with('user', 'admin', 'institution.location')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['batch_id'] ?? null, fn ($query, $batch) => $query->where('batch_id', $batch))
            ->when(isset($filters['flagged']), fn ($query) => $filters['flagged']
                ? $query->whereNotNull('flags')
                : $query->clean())
            ->when($filters['failed'] ?? null, fn ($query) => $query->whereNotNull('last_error'))
            ->when($filters['flag'] ?? null, fn ($query, $flag) => $query->whereJsonContains('flags', $flag))
            ->when($filters['kind'] ?? null, fn ($query, $kind) => $query->where('kind', $kind))
            ->when($filters['user_id'] ?? null, fn ($query, $user) => $query->where('user_id', $user))
            ->when($filters['country'] ?? null, fn ($query, $country) => $query->where(fn ($query) => $query
                ->where('payload->location->country', $country)
                ->orWhereHas('institution.location', fn ($query) => $query->where('country', $country))))
            ->when($filters['submitter'] ?? null, fn ($query, $submitter) => $query->where(fn ($query) => $query
                ->where('submitter_email', 'like', "%{$submitter}%")
                ->orWhereHas('user', fn ($query) => $query->where('email', 'like', "%{$submitter}%"))
                ->orWhereHas('admin', fn ($query) => $query->where('email', 'like', "%{$submitter}%"))))
            // Review order: the easy ones first, then by age.
            ->when($filters['review_order'] ?? false, fn ($query) => $query
                ->orderByRaw('case when flags is null and checked_at is not null then 0 else 1 end')
                ->orderBy('id'), fn ($query) => $query->orderByDesc('id'))
            ->paginate($filters['page_size'] ?? 10, ['*'], 'page', $filters['page_number'] ?? 1),
            __('Unable to retrieve submissions'),
            __('Submissions retrieved successfully')
        );
    }

    public function review(Submission $submission, string $action, Admin $reviewer, ?string $reason = null): ServiceResponse
    {
        return $this->execute(function () use ($submission, $action, $reviewer, $reason) {
            $submission = match ($action) {
                'approve' => $this->reviewer->approve($submission, $reviewer),
                'reject' => $this->reviewer->reject($submission, $reviewer, (string) $reason),
                'revert' => $this->reviewer->revert($submission, $reviewer),
            };

            SubmissionReviewed::deliver($submission, $reviewer);

            return $this->success($submission, __("Submission {$submission->status->value}"));
        }, __('Unable to review the submission'));
    }

    public function correct(Submission $submission, array $payload, ?string $sourceUrl): ServiceResponse
    {
        return $this->execute(
            fn () => $this->reviewer->correct($submission, $payload, $sourceUrl),
            __('Unable to save the correction'),
            __('Correction saved')
        );
    }
}
