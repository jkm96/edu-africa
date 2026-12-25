<div class="space-y-6">
    <x-ui.card :title="$editing ? __('Edit tag') : __('New tag')">
        <form wire:submit="save" class="grid items-start gap-4 sm:grid-cols-2">
            <x-ui.field wire:model="name" :label="__('Name')" required />
            <x-ui.field wire:model="slug" :label="__('Slug')" :hint="__('Used in addresses. Made from the name if left empty.')" />
            <div class="flex gap-3">
                <x-ui.button type="submit">{{ __('Save') }}</x-ui.button>
                @if ($editing)
                    <x-ui.button variant="secondary" wire:click="cancel">{{ __('Cancel') }}</x-ui.button>
                @endif
            </div>
        </form>
    </x-ui.card>

    @if ($tags->isEmpty())
        <x-ui.empty>{{ __('There are no tags yet.') }}</x-ui.empty>
    @else
        <x-ui.table :caption="__('Tags')">
            <x-slot:head><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Slug') }}</th><th scope="col">{{ __('Institutions') }}</th><th scope="col"><span class="sr-only">{{ __('Action') }}</span></th></tr></x-slot:head>
            @foreach ($tags as $tag)
                <tr wire:key="{{ $tag->id }}">
                    <td>{{ $tag->name }}</td>
                    <td>{{ $tag->slug }}</td>
                    <td class="tabular-nums">{{ $tag->institutions_count }}</td>
                    <td>
                        <x-ui.button variant="link" wire:click="edit({{ $tag->id }})" aria-label="{{ __('Edit :name', ['name' => $tag->name]) }}">{{ __('Edit') }}</x-ui.button>
                        @can('delete')
                            <x-ui.button variant="link" wire:click="delete({{ $tag->id }})" wire:confirm="{{ __('Delete this tag from every institution?') }}" aria-label="{{ __('Delete :name', ['name' => $tag->name]) }}">{{ __('Delete') }}</x-ui.button>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</div>
