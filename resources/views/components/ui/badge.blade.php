@props(['tone' => 'neutral'])

<span {{ $attributes->class(['inline-flex items-center rounded px-2 py-0.5 text-xs font-medium', [
    'neutral' => 'bg-background-elevated text-text-primary',
    'success' => 'bg-background-success text-text-success',
    'danger' => 'bg-background-danger text-text-danger',
    'warning' => 'bg-background-warning text-text-warning',
][$tone] ?? '']) }}>{{ $slot }}</span>
