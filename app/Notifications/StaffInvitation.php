<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class StaffInvitation extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * @return list<string>
     */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your EduAfrika moderator account'))
            ->line(__('You can now review submissions on EduAfrika. Set a password to begin.'))
            ->action(__('Set password'), URL::temporarySignedRoute('admin.invitation', now()->addDays(3), ['user' => $user->id]))
            ->line(__('The link works for three days, until you set a password.'));
    }
}
