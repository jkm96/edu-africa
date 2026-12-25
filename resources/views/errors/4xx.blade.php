<x-layouts.error :code="$exception->getStatusCode()" :title="__('This request did not work')">
    <p>{{ __('Go back and try again.') }}</p>
</x-layouts.error>
