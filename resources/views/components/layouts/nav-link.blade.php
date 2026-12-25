@props(['href', 'active' => false])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->class(['inline-flex items-center border-b-2 py-2 text-sm transition-colors', 'border-primary font-semibold text-primary' => $active, 'border-transparent text-text-muted hover:text-text-primary' => ! $active]) }}>{{ $slot }}</a>
