@props(['tone' => 'warning'])

<div role="{{ $tone === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class(['flex items-start gap-3 rounded-lg px-4 py-3 text-sm', [
    'success' => 'bg-background-success text-text-success',
    'danger' => 'bg-background-danger text-text-danger',
    'warning' => 'bg-background-warning text-text-warning',
    'neutral' => 'bg-background-elevated text-text-primary',
][$tone]]) }}>
    <x-ui.icon :name="['success' => 'check', 'neutral' => 'info'][$tone] ?? 'alert'" />
    <div class="min-w-0 flex-1 break-words">{{ $slot }}</div>
</div>
