<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BatchReviewed extends Mailable implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, int>  $counts  submissions by status
     */
    public function __construct(public string $batchId, public array $counts) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your EduAfrika import was reviewed'));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.batch-reviewed', with: [
            'url' => route('contribute.mine', ['batch' => $this->batchId]),
        ]);
    }
}
