{{-- Horizontal bars. The widths are SVG attributes because the security policy blocks inline styles. --}}
@props(['items']) {{-- label => count --}}

@php($max = max([1, ...array_values($items)]))

<dl class="space-y-3 text-sm">
    @foreach ($items as $label => $count)
        <div>
            <div class="flex justify-between gap-4">
                <dt>{{ $label }}</dt>
                <dd class="font-medium tabular-nums">{{ number_format($count) }}</dd>
            </div>
            <svg class="mt-1 block h-2 w-full overflow-hidden rounded-e bg-background-elevated rtl:-scale-x-100" aria-hidden="true">
                <rect class="fill-series-1" width="{{ round($count / $max * 100, 2) }}%" height="8" rx="4" />
                <rect class="fill-series-1" width="{{ $count ? 4 : 0 }}" height="8" />
            </svg>
        </div>
    @endforeach
</dl>
