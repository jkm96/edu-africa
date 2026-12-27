<x-slot:actions><x-ui.button :href="route('contribute.home')"><x-ui.icon name="plus" /> {{ __('Contribute') }}</x-ui.button></x-slot>

<div class="space-y-4">
    @if ($batch)
        <p class="text-sm">{{ __('Showing one import only.') }} <a class="text-primary underline" href="{{ route('contribute.mine') }}">{{ __('Show all') }}</a></p>
    @endif
    @forelse ($submissions as $submission)
        @php($open = in_array($submission->status->value, ['pending', 'unverified'], true))
        <article wire:key="{{ $submission->reference }}" class="rounded-card border border-border-primary bg-background-surface p-5 shadow-card text-sm">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="flex-1 text-base font-semibold">{{ $submission->payload['name'] ?? $submission->institution?->name ?? $submission->reference }}</h2>
                <x-ui.status :status="$submission->status" />
            </div>
            <p class="mt-1 text-text-muted">{{ __("panel.kind.{$submission->kind->value}") }}, {{ $submission->created_at->isoFormat('ll') }}</p>
            @if ($submission->rejection_reason)
                <p class="mt-2">{{ __('Reason:') }} {{ $submission->rejection_reason }}</p>
            @endif
            <div class="mt-2 flex flex-wrap gap-x-4">
                @if ($submission->status->value === 'unverified')
                    <x-ui.button variant="link" wire:click="confirm('{{ $submission->reference }}')">{{ __('Confirm and send') }}</x-ui.button>
                @endif
                @if ($open)
                    <x-ui.button variant="link" wire:click="ask('withdraw', { reference: '{{ $submission->reference }}' })">{{ __('Withdraw') }}</x-ui.button>
                @elseif (in_array($submission->status->value, ['rejected', 'withdrawn'], true))
                    @if ($submission->kind->value === 'create')
                        <x-ui.button variant="link" :href="route('contribute.create', ['copy' => $submission->reference])">{{ __('Correct and send again') }}</x-ui.button>
                    @elseif ($submission->institution && ! $submission->institution->trashed() && $submission->institution->isActive())
                        <x-ui.button variant="link" :href="route('contribute.correct', [$submission->institution->slug, 'copy' => $submission->reference])">{{ __('Correct and send again') }}</x-ui.button>
                    @endif
                @endif
            </div>
        </article>
    @empty
        <x-ui.empty>{{ __('You have not sent anything yet.') }}</x-ui.empty>
    @endforelse
    {{ $submissions->links() }}

    <x-ui.confirm :question="$this->question" />
</div>
