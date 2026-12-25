{{-- Used by both page link views: Livewire turns pages with actions, ordinary pages with addresses. --}}
@props(['paginator', 'elements', 'live' => false])

@php
    $name = $paginator->getPageName();
    $classes = 'inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg px-3 text-sm font-medium';
    $links = [['key' => 'previous', 'text' => __('pagination.previous'), 'page' => $paginator->currentPage() - 1, 'url' => $paginator->previousPageUrl(), 'wide' => true]];
    foreach ($elements as $index => $element) {
        if (is_string($element)) {
            $links[] = ['key' => "gap{$index}", 'text' => $element, 'url' => null, 'gap' => true];
        }
        foreach (is_array($element) ? $element : [] as $page => $url) {
            $links[] = ['key' => "page{$page}", 'text' => $page, 'page' => $page, 'url' => $url, 'label' => __('Go to page :page', ['page' => $page])];
        }
    }
    $links[] = ['key' => 'next', 'text' => __('pagination.next'), 'page' => $paginator->currentPage() + 1, 'url' => $paginator->nextPageUrl(), 'wide' => true];
@endphp

<div>
    @if ($paginator->hasPages())
        <nav aria-label="{{ __('Pages') }}" class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-text-muted">{{ __(':first to :last of :total', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => number_format($paginator->total())]) }}</p>
            <div class="flex items-center gap-1">
                @foreach ($links as $link)
                    <span wire:key="{{ $name }}-{{ $link['key'] }}" @class(['max-sm:hidden' => ! isset($link['wide'])])>
                        @if (isset($link['gap']))
                            <span class="{{ $classes }} text-text-muted" aria-hidden="true">{{ $link['text'] }}</span>
                        @elseif (! isset($link['wide']) && $link['page'] === $paginator->currentPage())
                            <span class="{{ $classes }} bg-primary-soft text-primary" aria-current="page">{{ $link['text'] }}</span>
                        @elseif ($link['url'] === null)
                            <span class="{{ $classes }} text-text-muted opacity-50" aria-disabled="true">{!! $link['text'] !!}</span>
                        @elseif ($live)
                            <button type="button" wire:click="gotoPage({{ $link['page'] }}, '{{ $name }}')" x-on:click="document.body.scrollIntoView()" wire:loading.attr="disabled" class="{{ $classes }} cursor-pointer hover:bg-background-elevated" @isset($link['label']) aria-label="{{ $link['label'] }}" @endisset>{!! $link['text'] !!}</button>
                        @else
                            <a href="{{ $link['url'] }}" class="{{ $classes }} hover:bg-background-elevated" @isset($link['label']) aria-label="{{ $link['label'] }}" @endisset>{!! $link['text'] !!}</a>
                        @endif
                    </span>
                @endforeach
            </div>
        </nav>
    @endif
</div>
