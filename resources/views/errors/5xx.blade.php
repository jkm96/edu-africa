<x-layouts.error :code="$exception->getStatusCode()" :title="__('Something went wrong')">
    <p>{{ __('The problem is on our side. Please try again later.') }}</p>
</x-layouts.error>
