@props(['href', 'active' => false])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->class(['py-2 text-sm', 'font-semibold text-primary underline underline-offset-4' => $active, 'text-text-muted hover:text-text-primary' => ! $active]) }}>{{ $slot }}</a>
