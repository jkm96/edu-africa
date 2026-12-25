<?php

namespace App\Services\Submission;

use App\Http\Requests\Submission\BulkReviewRequest;
use App\Http\Requests\Submission\ImportSubmissionsRequest;
use App\Http\Requests\Submission\StoreSubmissionRequest;
use App\Http\Requests\Submission\SubmissionQueryRequest;
use App\Models\Submission;
use App\Models\User;

interface SubmissionServiceInterface
{
    public function index(SubmissionQueryRequest $request);

    public function store(StoreSubmissionRequest $request);

    public function status(Submission $submission);

    public function show(Submission $submission);

    public function confirm(Submission $submission): bool;

    public function import(ImportSubmissionsRequest $request);

    /**
     * @param  'approve'|'reject'|'revert'  $action
     */
    public function review(Submission $submission, string $action, User $reviewer, ?string $reason = null);

    public function bulkReview(BulkReviewRequest $request);

    public function batch(string $batchId);

    public function revertBatch(string $batchId, User $reviewer);
}
