<x-layouts.contribute :title="$confirmed ? __('Submission confirmed') : __('Confirm your submission')">
    @if ($confirmed)
        <x-ui.notice tone="success">{{ __('A moderator will review it.') }}</x-ui.notice>
        <p class="text-sm">{{ __('Your reference:') }} <code class="select-all font-semibold break-all">{{ $submission->reference }}</code></p>
        <x-ui.button :href="route('contribute.track', ['reference' => $submission->reference])">{{ __('Track it') }}</x-ui.button>
    @else
        <x-ui.card>
            <form method="post" action="{{ request()->fullUrl() }}" class="space-y-4">
                @csrf
                <p>{{ __('Press the button to send your submission for review.') }}</p>
                <p class="text-sm text-text-muted">
                    {{ __('By confirming, you agree to publish it under') }}
                    <a class="text-primary underline" href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>
                    {{ __('and confirm that you have the right to do so.') }}
                </p>
                <x-ui.button type="submit">{{ __('Confirm') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endif
</x-layouts.contribute>
