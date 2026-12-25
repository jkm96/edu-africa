@props(['tone' => 'warning'])

<div role="{{ $tone === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class(['rounded-lg px-4 py-3 text-sm', [
    'success' => 'bg-background-success text-text-success',
    'danger' => 'bg-background-danger text-text-danger',
    'warning' => 'bg-background-warning text-text-warning',
    'neutral' => 'bg-background-elevated text-text-primary',
][$tone]]) }}>{{ $slot }}</div>
