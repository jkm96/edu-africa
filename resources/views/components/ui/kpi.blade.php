{{-- One number. With an address it is a link. --}}
@props(['label', 'value', 'href' => null, 'icon' => null, 'tone' => 'neutral', 'hint' => null])

@php($tag = $href ? 'a' : 'div')

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['block rounded-card border border-border-primary bg-background-surface p-4 shadow-card', 'transition-colors hover:border-primary' => $href]) }}>
    <span class="flex items-center justify-between gap-2 text-sm text-text-muted">
        {{ $label }}
        @if ($icon)
            <x-ui.icon :name="$icon" @class([['neutral' => '', 'success' => 'text-text-success', 'danger' => 'text-text-danger', 'warning' => 'text-text-warning'][$tone]]) />
        @endif
    </span>
    <span class="mt-1 block text-2xl font-semibold">{{ is_int($value) ? number_format($value) : $value }}</span>
    @if ($hint)
        <span class="mt-1 block text-xs text-text-muted">{{ $hint }}</span>
    @endif
</{{ $tag }}>
