@use('App\Utils\{Countries, Labels}')

<x-slot:actions><x-ui.button :href="route('admin.institution.create')"><x-ui.icon name="plus" /> {{ __('Add an institution') }}</x-ui.button></x-slot>

<div class="space-y-4">
    <x-ui.card>
    <div class="grid items-end gap-4 sm:grid-cols-3">
        <x-ui.field type="search" wire:model.live.debounce.400ms="search" :label="__('Search')" />
        <x-ui.field type="select" wire:model.live="country" :label="__('Country')" :options="Countries::NAMES" :blank="__('All')" />
        <div class="flex flex-wrap gap-x-6">
            <x-ui.checkbox wire:model.live="deactivated">{{ __('Only deactivated') }}</x-ui.checkbox>
            @can('delete')
                <x-ui.checkbox wire:model.live="deleted">{{ __('Show deleted') }}</x-ui.checkbox>
            @endcan
        </div>
    </div>
    </x-ui.card>

    @if ($institutions->isEmpty())
        <x-ui.empty>{{ __('No institutions match.') }}</x-ui.empty>
    @else
        <x-ui.table :caption="__('Institutions')">
            <x-slot:head>
                <tr>
                    <th scope="col">{{ __('Name') }}</th>
                    <th scope="col">{{ __('Type') }}</th>
                    <th scope="col">{{ __('Place') }}</th>
                    <th scope="col">{{ __('Last verified on') }}</th>
                    @if ($deleted)<th scope="col"><span class="sr-only">{{ __('Action') }}</span></th>@endif
                </tr>
            </x-slot:head>
            @foreach ($institutions as $institution)
                <tr wire:key="{{ $institution->id }}">
                    <td>
                        @if ($deleted)
                            {{ $institution->name }}
                        @else
                            <a class="font-medium text-primary underline" href="{{ route('admin.institution', $institution) }}">{{ $institution->name }}</a>
                        @endif
                        @unless ($institution->isActive())<x-ui.badge tone="warning">{{ __('Deactivated') }}</x-ui.badge>@endunless
                    </td>
                    <td>{{ Labels::value('type', $institution->type) }}</td>
                    <td>{{ collect([$institution->location->city, Countries::name($institution->location->country)])->filter()->join(', ') }}</td>
                    <td>{{ $institution->last_verified_on ? substr($institution->last_verified_on, 0, 10) : '–' }}</td>
                    @if ($deleted)
                        <td>@can('delete')<x-ui.button variant="link" wire:click="restore({{ $institution->id }})">{{ __('Restore') }}</x-ui.button>@endcan</td>
                    @endif
                </tr>
            @endforeach
        </x-ui.table>
        {{ $institutions->links() }}
    @endif

    @can('delete')
        <x-ui.card :title="__('Public downloads')">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <p class="text-sm text-text-muted">
                    {{ $downloadsBuilt ? __('Last built :time.', ['time' => $downloadsBuilt->diffForHumans()]) : __('Not built yet.') }}
                    {{ __('They are rebuilt every night. Rebuild them now if something must disappear from them sooner.') }}
                </p>
                <x-ui.button variant="secondary" wire:click="rebuildDownloads">{{ __('Rebuild now') }}</x-ui.button>
            </div>
        </x-ui.card>
    @endcan
</div>
