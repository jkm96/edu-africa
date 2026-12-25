{{-- The header, the content and the footer all use this, so that their edges line up. --}}
<div data-container {{ $attributes->class('mx-auto w-full max-w-6xl px-4 sm:px-6') }}>{{ $slot }}</div>
