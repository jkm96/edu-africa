@props(['status'])

<x-ui.badge :tone="match ($status->value) {
    'approved' => 'success', 'rejected' => 'danger', 'pending', 'unverified' => 'warning', default => 'neutral',
}">{{ __("panel.status.{$status->value}") }}</x-ui.badge>
