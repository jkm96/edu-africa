@props(['variant' => 'primary', 'href' => null, 'type' => 'button'])

@php
    $classes = 'inline-flex min-h-10 cursor-pointer items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-50 '.([
        'primary' => 'bg-primary text-on-primary hover:bg-primary-hover',
        'secondary' => 'border border-border-field bg-background-surface text-text-primary hover:bg-background-elevated',
        'danger' => 'border border-text-danger text-text-danger hover:bg-background-danger',
        'link' => 'px-1 text-primary underline underline-offset-2 hover:text-primary-hover',
    ][$variant] ?? '');
    $target = $attributes->wire('click')->value() ?: null;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @if ($target) wire:loading.attr="disabled" wire:target="{{ $target }}" @endif {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
