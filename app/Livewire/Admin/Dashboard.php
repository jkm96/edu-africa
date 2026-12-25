<?php

namespace App\Livewire\Admin;

use App\Models\Submission;
use App\Utils\Enums\SubmissionStatus;

class Dashboard extends AdminComponent
{
    public function render()
    {
        $waiting = fn () => Submission::where('status', SubmissionStatus::PENDING);

        return view('livewire.admin.dashboard', [
            'waiting' => $waiting()->count(),
            // Not reviewable yet: the sender has not opened the link in the email.
            'unconfirmed' => Submission::where('status', SubmissionStatus::UNVERIFIED)->count(),
            'flagged' => $waiting()->whereNotNull('flags')->count(),
            'failed' => $waiting()->whereNotNull('last_error')->count(),
            'oldest' => $waiting()->oldest('id')->first()?->created_at,
            // Confirming an email changes updated_at, so this counts from when the check was due.
            'checksAreLate' => $waiting()->whereNull('checked_at')->where('updated_at', '<', now()->subMinutes(10))->exists(),
        ])->title(__('Overview'));
    }
}
