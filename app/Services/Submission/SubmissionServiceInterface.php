<?php

namespace App\Services\Submission;

use App\Models\Admin;
use App\Models\Submission;
use App\Support\ServiceResponse;

interface SubmissionServiceInterface
{
    /** data: LengthAwarePaginator<Submission> with users loaded */
    public function index(array $filters): ServiceResponse;

    /**
     * data: Submission in its new state
     *
     * @param  'approve'|'reject'|'revert'  $action
     */
    public function review(Submission $submission, string $action, Admin $reviewer, ?string $reason = null): ServiceResponse;

    /** Fix a waiting submission before approval. data: Submission */
    public function correct(Submission $submission, array $payload, ?string $sourceUrl): ServiceResponse;
}
