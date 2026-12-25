<?php

namespace App\Mail;

use App\Models\Admin;
use App\Models\Submission;
use App\Utils\Enums\SubmissionStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Mail;

/**
 * Tells the submitter what became of one submission. Imports get BatchReviewed instead.
 */
class SubmissionReviewed extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public Submission $submission) {}

    public static function deliver(Submission $submission, Admin $reviewer): void
    {
        $decided = in_array($submission->status, [SubmissionStatus::APPROVED, SubmissionStatus::REJECTED], true);
        $address = $submission->senderEmail();

        if ($decided && $address !== null && $submission->batch_id === null && $submission->admin_id !== $reviewer->id) {
            // A mail problem must not turn a finished review into an error.
            rescue(fn () => Mail::to($address)->queue(new self($submission)));
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->submission->status === SubmissionStatus::APPROVED
            ? __('Your EduAfrika submission was approved')
            : __('Your EduAfrika submission was not approved'));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.submission-reviewed', with: [
            'url' => $this->submission->admin_id !== null
                ? route('admin.submission', $this->submission)
                : route('contribute.track', ['reference' => $this->submission->reference]),
        ]);
    }
}
