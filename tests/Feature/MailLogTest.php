<?php

namespace Tests\Feature;

use App\Mail\SignInLinkMail;
use App\Models\Admin;
use App\Notifications\StaffInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_email_is_logged_in_local_development_only(): void
    {
        $admin = Admin::factory()->create(['email' => 'staff@example.org']);
        $send = function () use ($admin) {
            Mail::to('someone@example.org')->queue(new SignInLinkMail('token'));
            $admin->notify(new StaffInvitation);
            $admin->sendPasswordResetNotification('token');
        };

        Log::spy();
        $send();
        Log::shouldNotHaveReceived('info');

        $this->app['env'] = 'local';
        $send();
        $this->app['env'] = 'testing';

        Log::shouldHaveReceived('info')->times(3);
        Log::shouldHaveReceived('info')->withArgs(fn (string $line) => str_starts_with($line, 'Sending email to someone@example.org: '))->once();
        Log::shouldHaveReceived('info')->with('Sending email to staff@example.org: Your EduAfrika moderator account')->once();
        Log::shouldHaveReceived('info')->withArgs(fn (string $line) => str_contains($line, 'Reset Password'))->once();
    }
}
