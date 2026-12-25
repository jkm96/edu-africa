@props(['label', 'value', 'href' => null])

<a href="{{ $href }}" class="block rounded-lg border border-border-primary bg-background-surface p-4 hover:border-primary">
    <span class="block text-sm text-text-muted">{{ $label }}</span>
    <span class="mt-1 block text-2xl font-semibold tabular-nums">{{ $value }}</span>
</a>
