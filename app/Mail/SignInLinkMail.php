<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Encrypted while queued, because the link signs its holder in.
 */
class SignInLinkMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * @param  string|null  $token  null for staff, who must use their password
     */
    public function __construct(public ?string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Sign in to EduAfrika'));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.sign-in-link', with: [
            'url' => $this->token === null ? route('login') : route('contribute.sign-in.confirm', $this->token),
            'isStaff' => $this->token === null,
        ]);
    }
}
