@props(['caption'])

{{-- Focusable, so that keyboard users can scroll a wide table. --}}
<div class="relative overflow-x-auto rounded-card border border-border-primary bg-background-surface shadow-card" tabindex="0" role="region" aria-label="{{ $caption }}">
    <table class="w-full border-collapse text-start text-sm [&_td]:px-4 [&_td]:py-3 [&_th]:px-4 [&_th]:py-3 [&_th]:text-start [&_tbody_tr]:border-t [&_tbody_tr]:border-border-primary [&_tbody_tr]:hover:bg-background-base">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead class="bg-background-base text-xs font-semibold text-text-muted">{{ $head }}</thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
