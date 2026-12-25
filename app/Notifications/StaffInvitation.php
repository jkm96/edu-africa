<?php

namespace App\Notifications;

use App\Models\Admin;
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
    public function via(Admin $admin): array
    {
        return ['mail'];
    }

    public function toMail(Admin $admin): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your EduAfrika moderator account'))
            ->line(__('You can now review submissions on EduAfrika. Set a password to begin.'))
            ->action(__('Set password'), url(URL::temporarySignedRoute('admin.invitation', now()->addDays(3), ['admin' => $admin->id], absolute: false)))
            ->line(__('The link works for three days, until you set a password.'));
    }
}
