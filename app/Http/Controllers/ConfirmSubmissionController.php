<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use App\Services\Submission\SubmissionIntake;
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

    public function store(Submission $submission, SubmissionIntake $intake)
    {
        abort_if($intake->confirm($submission)->failed(), 500);

        return view('submissions.confirm', ['submission' => $submission, 'confirmed' => true]);
    }
}
