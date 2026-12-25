@props(['caption'])

{{-- Focusable, so that keyboard users can scroll a wide table. --}}
<div class="relative overflow-x-auto rounded-lg border border-border-primary bg-background-surface" tabindex="0" role="region" aria-label="{{ $caption }}">
    <table class="w-full border-collapse text-start text-sm [&_td]:px-3 [&_td]:py-2 [&_th]:px-3 [&_th]:py-2 [&_th]:text-start [&_tbody_tr]:border-t [&_tbody_tr]:border-border-primary">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead class="bg-background-elevated text-xs font-semibold text-text-muted">{{ $head }}</thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
