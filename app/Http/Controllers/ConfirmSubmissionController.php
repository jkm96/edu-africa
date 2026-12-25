<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use App\Services\Submission\SubmissionServiceInterface;
use App\Utils\Enums\SubmissionStatus;

class ConfirmSubmissionController extends Controller
{
    /**
     * Opening the link changes nothing, because mail scanners open links too.
     */
    public function show(Submission $submission)
    {
        return view('submissions.confirm', [
            'submission' => $submission,
            'confirmed' => $submission->status !== SubmissionStatus::UNVERIFIED,
        ]);
    }

    public function store(Submission $submission, SubmissionServiceInterface $submissionService)
    {
        $submissionService->confirm($submission);

        return view('submissions.confirm', ['submission' => $submission, 'confirmed' => true]);
    }
}
