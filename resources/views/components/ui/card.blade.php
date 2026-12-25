@props(['title' => null])

<section {{ $attributes->class('rounded-lg border border-border-primary bg-background-surface') }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-primary px-4 py-3">
            <h2 class="text-base font-semibold">{{ $title }}</h2>
            {{ $actions ?? '' }}
        </div>
    @endif
    <div class="p-4">{{ $slot }}</div>
</section>
