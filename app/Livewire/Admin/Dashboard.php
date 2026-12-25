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
            'flagged' => $waiting()->whereNotNull('flags')->count(),
            'failed' => $waiting()->whereNotNull('last_error')->count(),
            'oldest' => $waiting()->oldest('id')->first()?->created_at,
            // Confirming an email changes updated_at, so this counts from when the check was due.
            'checksAreLate' => $waiting()->whereNull('checked_at')->where('updated_at', '<', now()->subMinutes(10))->exists(),
        ])->title(__('Overview'));
    }
}
