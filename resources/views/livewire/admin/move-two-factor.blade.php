<div>
    <x-ui.button variant="danger" wire:click="$set('asking', true)">{{ __('Move to a new phone') }}</x-ui.button>

    <x-ui.modal wire:model="asking" :title="__('Move to a new phone')">
        <p class="text-sm">{{ __('Remove two-factor authentication from the old phone?') }}</p>
        <form method="post" action="{{ route('two-factor.disable') }}" class="flex flex-wrap justify-end gap-3">
            @csrf
            @method('DELETE')
            <x-ui.button variant="secondary" x-on:click="open = false">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button type="submit" variant="danger">{{ __('Move to a new phone') }}</x-ui.button>
        </form>
    </x-ui.modal>
</div>
