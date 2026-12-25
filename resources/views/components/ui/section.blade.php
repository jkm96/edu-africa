@props(['title', 'description' => null])

<section {{ $attributes->class('space-y-3') }}>
    <div>
        <h2 class="text-lg font-semibold tracking-tight">{{ $title }}</h2>
        @if ($description)
            <p class="text-sm text-text-muted">{{ $description }}</p>
        @endif
    </div>
    {{ $slot }}
</section>
