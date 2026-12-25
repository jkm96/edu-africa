@props(['title' => null])

<section {{ $attributes->class('rounded-card border border-border-primary bg-background-surface shadow-card') }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-2 px-5 pt-5">
            <h2 class="text-base font-semibold">{{ $title }}</h2>
            {{ $actions ?? '' }}
        </div>
    @endif
    <div class="p-5">{{ $slot }}</div>
</section>
