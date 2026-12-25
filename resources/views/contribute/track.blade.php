<x-layouts.contribute :title="__('Track a submission')" :description="__('See where your submission is in the review.')">
    <x-ui.card>
        <form method="get" action="{{ route('contribute.track') }}" class="space-y-4">
            <x-ui.field name="reference" :label="__('Reference')" :value="$reference" :hint="__('The 26 characters you received when you sent it')" autocomplete="off" required />
            <x-ui.bot-trap name="nickname" />
            <x-ui.button type="submit">{{ __('Check') }}</x-ui.button>
        </form>
    </x-ui.card>
    @if ($submission)
        <x-ui.card :title="__('Status')">
            <p role="status" class="flex flex-wrap items-center gap-3"><x-ui.status :status="$submission->status" /> {{ __("panel.status_help.{$submission->kind->value}.{$submission->status->value}") }}</p>
            @if ($submission->rejection_reason)
                <p class="mt-3 text-sm">{{ __('Reason:') }} {{ $submission->rejection_reason }}</p>
            @endif
        </x-ui.card>
    @elseif ($isBot)
        <x-ui.notice tone="danger">{{ __('Leave the hidden field empty.') }}</x-ui.notice>
    @elseif ($reference !== '')
        <x-ui.notice tone="danger">{{ __('No submission has this reference.') }}</x-ui.notice>
    @endif
</x-layouts.contribute>
