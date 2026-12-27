@php($link = 'text-primary underline')

<x-ui.checkbox {{ $attributes }}>
    {{ __('I have the right to share this, and agree to publish it under') }}
    <a class="{{ $link }}" href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener">CC BY 4.0</a>.
    @if (\App\Support\Legal::ready())
        {{ __('I also accept the') }} <a class="{{ $link }}" href="{{ route('terms') }}" target="_blank" rel="noopener">{{ __('terms of use') }}</a>.
    @endif
</x-ui.checkbox>
