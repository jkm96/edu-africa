<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Submission\ImportSubmissionsRequest;
use App\Http\Requests\Submission\StoreSubmissionRequest;
use App\Models\Submission;
use App\Services\Submission\SubmissionServiceInterface;

/**
 * @group Submissions
 *
 * Suggest new institutions and corrections. Nothing is published before review.
 */
class SubmissionController extends Controller
{
    public function __construct(private SubmissionServiceInterface $submissionService) {}

    /**
     * Send a submission.
     *
     * Works without a token, but the email address must then be confirmed.
     */
    public function store(StoreSubmissionRequest $request)
    {
        return $this->submissionService->store($request);
    }

    /**
     * Check the status of a submission.
     */
    public function status(Submission $submission)
    {
        return $this->submissionService->status($submission);
    }

    /**
     * Import new institutions from a CSV file.
     *
     * For partners. The first row names the columns, such as name, type, ownership_type,
     * location.country, location.city and source_url. At most 1000 rows.
     *
     * @authenticated
     */
    public function import(ImportSubmissionsRequest $request)
    {
        return $this->submissionService->import($request);
    }
}
