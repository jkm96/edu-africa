<?php

namespace App\Services\Submission;

use App\Models\Submission;
use App\Models\User;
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
    public function review(Submission $submission, string $action, User $reviewer, ?string $reason = null): ServiceResponse;
}
