<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Submission\BulkReviewRequest;
use App\Http\Requests\Submission\SubmissionQueryRequest;
use App\Models\Submission;
use App\Services\Submission\SubmissionServiceInterface;
use Illuminate\Http\Request;

/**
 * @group Submission review
 *
 * For moderators.
 *
 * @authenticated
 */
class SubmissionReviewController extends Controller
{
    public function __construct(private SubmissionServiceInterface $submissionService) {}

    /**
     * List submissions.
     */
    public function index(SubmissionQueryRequest $request)
    {
        return $this->submissionService->index($request);
    }

    /**
     * Show a submission in full.
     */
    public function show(Submission $submission)
    {
        return $this->submissionService->show($submission);
    }

    /**
     * Approve a submission and publish it.
     */
    public function approve(Request $request, Submission $submission)
    {
        return $this->submissionService->review($submission, 'approve', $request->user());
    }

    /**
     * Reject a submission.
     */
    public function reject(Request $request, Submission $submission)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->submissionService->review($submission, 'reject', $request->user(), $data['reason']);
    }

    /**
     * Undo an approval.
     *
     * Refused if the institution was changed again afterwards.
     */
    public function revert(Request $request, Submission $submission)
    {
        return $this->submissionService->review($submission, 'revert', $request->user());
    }

    /**
     * Approve or reject many submissions.
     */
    public function bulkReview(BulkReviewRequest $request)
    {
        return $this->submissionService->bulkReview($request);
    }

    /**
     * Show the progress of a batch.
     */
    public function batch(string $batch)
    {
        return $this->submissionService->batch($batch);
    }

    /**
     * Undo every approval in a batch.
     */
    public function revertBatch(Request $request, string $batch)
    {
        return $this->submissionService->revertBatch($batch, $request->user());
    }
}
