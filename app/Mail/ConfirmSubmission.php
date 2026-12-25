<?php

namespace App\Mail;

use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

/**
 * Contains nothing the submitter wrote, so it cannot be used to send spam.
 */
class ConfirmSubmission extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public Submission $submission) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirm your EduAfrika submission');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.confirm-submission', with: [
            'url' => $this->url(),
            'reference' => $this->submission->reference,
            'trackUrl' => route('contribute.track', ['reference' => $this->submission->reference]),
        ]);
    }

    public function url(): string
    {
        // Only the path is signed: the address the app sees may differ from APP_URL.
        return url(URL::temporarySignedRoute(
            'submissions.confirm',
            now()->addHours(48),
            ['submission' => $this->submission->reference],
            absolute: false
        ));
    }
}
