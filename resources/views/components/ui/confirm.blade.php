{{-- Asks before an action runs. For components that use the ConfirmsActions trait. --}}
@props(['question'])

<x-ui.modal wire:model="asking" :title="$question['title']">
    <p class="text-sm">{{ $question['message'] }}</p>
    <div class="flex flex-wrap justify-end gap-3">
        <x-ui.button variant="secondary" x-on:click="open = false">{{ __('Cancel') }}</x-ui.button>
        <x-ui.button variant="danger" wire:click="proceed">{{ $question['title'] }}</x-ui.button>
    </div>
</x-ui.modal>
