<?php

namespace App\Livewire\Admin;

use App\Services\Admin\DashboardStats;

class Dashboard extends AdminComponent
{
    public function render(DashboardStats $stats)
    {
        $statuses = $stats->byStatus();

        return view('livewire.admin.dashboard', $stats->waiting() + [
            'statuses' => $statuses,
            'waiting' => $statuses['pending'],
            // Not reviewable yet: the sender has not opened the link in the email.
            'unconfirmed' => $statuses['unverified'],
            'approvedThisWeek' => $stats->approvedSince(now()->subDays(7)),
            'approvalRate' => $stats::approvalRate($statuses),
            'catalogue' => $stats->catalogue(),
            'quality' => $stats->quality(),
            'activity' => $stats->activity(),
            'types' => $stats->byType(),
            'countries' => $stats->topCountries(),
            'decisions' => $stats->recentDecisions(),
        ])->title(__('Overview'));
    }
}
