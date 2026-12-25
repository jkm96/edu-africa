{{-- Received and approved per day. Sizes are SVG attributes because the security policy blocks inline styles. --}}
@props(['days'])

@php
    $series = [
        'received' => ['label' => __('Received'), 'stroke' => 'stroke-series-2', 'mark' => 'bg-series-2'],
        'approved' => ['label' => __('Approved'), 'stroke' => 'stroke-series-1', 'mark' => 'bg-series-1'],
    ];
    $last = count($days) - 1;
    $peak = max([1, ...array_column($days, 'received'), ...array_column($days, 'approved')]);
    // An even top, so that the middle line is a whole number: 2, 4, 10, 20, 40, 100 ...
    $size = 10 ** (int) floor(log10($peak));
    $top = collect([2, 4, 10])->map(fn ($step) => $step * $size)->first(fn ($value) => $value >= $peak);
    $points = fn (string $key) => collect($days)->map(fn ($day, $i) => round($i / $last * 100, 3).','.round(100 - $day[$key] / $top * 100, 3))->join(' ');
    $data = array_map(fn ($day) => ['day' => $day['date']->isoFormat('ll'), 'received' => $day['received'], 'approved' => $day['approved']], $days);
    $summary = __(':received received and :approved approved in the last :days days.', [
        'received' => array_sum(array_column($days, 'received')), 'approved' => array_sum(array_column($days, 'approved')), 'days' => count($days),
    ]);
@endphp

<div x-data="{ at: null, days: {{ \Illuminate\Support\Js::from($data) }}, move(step) { this.at = Math.min({{ $last }}, Math.max(0, (this.at ?? {{ $last }}) + step)) } }">
    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 text-sm">
        <p class="text-text-muted">{{ $summary }}</p>
        <ul class="flex gap-4">
            @foreach ($series as $line)
                <li class="flex items-center gap-2"><span class="{{ $line['mark'] }} h-0.5 w-4 rounded-full" aria-hidden="true"></span>{{ $line['label'] }}</li>
            @endforeach
        </ul>
    </div>

    <div class="mt-4 flex gap-3" dir="ltr">
        <div class="flex h-44 flex-col justify-between text-end text-xs leading-none text-text-muted tabular-nums" aria-hidden="true">
            <span>{{ number_format($top) }}</span><span>{{ number_format($top / 2) }}</span><span>0</span>
        </div>
        <div class="min-w-0 flex-1">
            <div class="relative h-44" tabindex="0" role="group" aria-label="{{ $summary }} {{ __('Use the arrow keys to read each day.') }}"
                 x-on:pointermove="const box = $el.getBoundingClientRect(); at = Math.min({{ $last }}, Math.max(0, Math.round(($event.clientX - box.left) / box.width * {{ $last }})))"
                 x-on:pointerleave="at = null" x-on:blur="at = null" x-on:keydown.left.prevent="move(-1)" x-on:keydown.right.prevent="move(1)">
                <svg class="absolute inset-0 size-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none" fill="none" aria-hidden="true">
                    @foreach ([0, 50, 100] as $y)
                        <line class="stroke-border-primary" x1="0" x2="100" y1="{{ $y }}" y2="{{ $y }}" stroke-width="1" vector-effect="non-scaling-stroke" />
                    @endforeach
                    @foreach ($series as $key => $line)
                        <polyline class="{{ $line['stroke'] }}" points="{{ $points($key) }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                    @endforeach
                    <line x-cloak x-show="at !== null" class="stroke-text-muted" x-bind:x1="(at ?? 0) / {{ $last }} * 100" x-bind:x2="(at ?? 0) / {{ $last }} * 100" y1="0" y2="100" stroke-width="1" vector-effect="non-scaling-stroke" />
                </svg>
                <div x-cloak x-show="at !== null" aria-live="polite" class="pointer-events-none absolute top-0 z-10 w-36 rounded-lg border border-border-primary bg-background-surface p-3 text-xs shadow-lg"
                     x-bind:style="{ left: at > {{ $last / 2 }} ? 'auto' : `calc(${at / {{ $last }} * 100}% + 8px)`, right: at > {{ $last / 2 }} ? `calc(${100 - at / {{ $last }} * 100}% + 8px)` : 'auto' }">
                    <p class="mb-1 text-text-muted" x-text="days[at]?.day"></p>
                    @foreach ($series as $key => $line)
                        <p class="flex items-center gap-2"><span class="{{ $line['mark'] }} h-0.5 w-3" aria-hidden="true"></span><strong x-text="days[at]?.{{ $key }}"></strong> <span class="text-text-muted">{{ $line['label'] }}</span></p>
                    @endforeach
                </div>
            </div>
            <div class="mt-2 flex justify-between text-xs text-text-muted" aria-hidden="true">
                <span>{{ $days[0]['date']->isoFormat('ll') }}</span><span>{{ __('Today') }}</span>
            </div>
        </div>
    </div>

    <details class="mt-3 text-sm">
        <summary class="cursor-pointer py-1 text-primary">{{ __('Show as a table') }}</summary>
        <div class="mt-2 max-h-72 overflow-y-auto">
            <x-ui.table :caption="__('Submissions per day')">
                <x-slot:head><tr><th scope="col">{{ __('Day') }}</th><th scope="col">{{ __('Received') }}</th><th scope="col">{{ __('Approved') }}</th></tr></x-slot:head>
                @foreach (array_reverse($data) as $day)
                    <tr><td>{{ $day['day'] }}</td><td class="tabular-nums">{{ $day['received'] }}</td><td class="tabular-nums">{{ $day['approved'] }}</td></tr>
                @endforeach
            </x-ui.table>
        </div>
    </details>
</div>
