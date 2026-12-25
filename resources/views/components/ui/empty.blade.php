@props(['icon' => 'inbox'])

<div {{ $attributes->class('flex flex-col items-center gap-3 rounded-card border border-dashed border-border-field px-6 py-10 text-center text-sm text-text-muted') }}>
    <x-ui.icon :name="$icon" class="size-7" />
    <div>{{ $slot }}</div>
    {{ $action ?? '' }}
</div>
