<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Submission\ImportSubmissionsRequest;
use App\Http\Requests\Submission\StoreSubmissionRequest;
use App\Http\Resources\SubmissionStatusResource;
use App\Models\Submission;
use App\Services\Submission\SubmissionIntake;
use App\Support\ServiceResponse;

/**
 * @group Submissions
 *
 * Suggest new institutions and corrections. Nothing is published before review.
 */
class SubmissionController extends Controller
{
    public function __construct(private SubmissionIntake $intake) {}

    /**
     * Send a submission.
     *
     * Works without a token, but the email address must then be confirmed.
     */
    public function store(StoreSubmissionRequest $request)
    {
        $data = $request->validated();

        return $this->respond($this->intake->submit(
            payload: $data['data'],
            target: $request->target(),
            sourceUrl: $data['source_url'] ?? null,
            sender: $request->user('sanctum'),
            email: $data['email'] ?? null,
            ip: $request->ip(),
        ), SubmissionStatusResource::class, 202);
    }

    /**
     * Check the status of a submission.
     */
    public function status(Submission $submission)
    {
        return $this->respond(
            ServiceResponse::success($submission, 'Submission retrieved successfully'),
            SubmissionStatusResource::class
        );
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
        return $this->respond($this->intake->import($request->file('file')->getRealPath(), $request->user()), successCode: 202);
    }
}
