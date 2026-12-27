@if (\App\Support\Legal::ready())
    <p class="text-xs text-text-muted"><a class="underline underline-offset-2 hover:text-text-primary" href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('How we use your email') }}</a></p>
@endif
