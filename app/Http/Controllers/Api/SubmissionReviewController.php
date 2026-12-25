<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Submission\BulkReviewRequest;
use App\Http\Requests\Submission\SubmissionQueryRequest;
use App\Http\Resources\SubmissionResource;
use App\Models\Submission;
use App\Services\Submission\BulkReview;
use App\Services\Submission\SubmissionServiceInterface;
use App\Support\ServiceResponse;
use Illuminate\Http\JsonResponse;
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
    public function __construct(
        private SubmissionServiceInterface $submissionService,
        private BulkReview $bulkReview,
    ) {}

    /**
     * List submissions.
     */
    public function index(SubmissionQueryRequest $request)
    {
        return $this->respond($this->submissionService->index($request->validated()), SubmissionResource::class);
    }

    /**
     * Show a submission in full.
     */
    public function show(Submission $submission)
    {
        return $this->respond(
            ServiceResponse::success($submission->load('user'), 'Submission retrieved successfully'),
            SubmissionResource::class
        );
    }

    /**
     * Approve a submission and publish it.
     */
    public function approve(Request $request, Submission $submission)
    {
        return $this->respond($this->submissionService->review($submission, 'approve', $request->user()), SubmissionResource::class);
    }

    /**
     * Reject a submission.
     */
    public function reject(Request $request, Submission $submission)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->respond($this->submissionService->review($submission, 'reject', $request->user(), $data['reason']), SubmissionResource::class);
    }

    /**
     * Undo an approval.
     *
     * Refused if the institution was changed again afterwards.
     */
    public function revert(Request $request, Submission $submission)
    {
        return $this->respond($this->submissionService->review($submission, 'revert', $request->user()), SubmissionResource::class);
    }

    /**
     * Approve or reject many submissions.
     */
    public function bulkReview(BulkReviewRequest $request)
    {
        $data = $request->validated();
        $reason = $data['reason'] ?? null;
        $dryRun = $request->boolean('dry_run');

        if (! isset($data['batch_id'])) {
            return $this->respond($this->bulkReview->references(
                $data['references'],
                $data['action'],
                $request->user(),
                $reason,
                $request->boolean('include_flagged'),
                $dryRun,
            ));
        }

        return $dryRun
            ? $this->respond($this->bulkReview->previewBatch($data['batch_id'], $data['action']))
            : $this->queued($this->bulkReview->batch($data['batch_id'], $data['action'], $request->user(), $reason));
    }

    /**
     * Show the progress of a batch.
     */
    public function batch(string $batch)
    {
        return $this->respond($this->bulkReview->progress($batch));
    }

    /**
     * Undo every approval in a batch.
     */
    public function revertBatch(Request $request, string $batch)
    {
        return $this->queued($this->bulkReview->batch($batch, 'revert', $request->user()));
    }

    private function queued(ServiceResponse $response): JsonResponse
    {
        if ($response->succeeded()) {
            $response->data['progress_url'] = route('submissions.batch', $response->data['batch_id']);
        }

        return $this->respond($response, successCode: 202);
    }
}
