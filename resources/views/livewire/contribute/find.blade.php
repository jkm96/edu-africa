@use('App\Utils\{Countries, Labels}')

<x-slot:description>{{ __('Search first. If the institution is listed, correct it. If not, add it.') }}</x-slot>

<div class="space-y-6">
    <x-ui.card>
        <x-ui.field type="search" wire:model.live.debounce.400ms="search" :label="__('Name of the institution')" :hint="__('Type at least two letters.')" autofocus />
    </x-ui.card>

    <div aria-live="polite" class="space-y-4">
        @if ($institutions !== null)
            @if ($institutions->isEmpty())
                <x-ui.empty>
                    {{ __('Nothing found for ":term".', ['term' => $term]) }}
                    <x-slot:action><x-ui.button :href="route('contribute.create', ['name' => $term])"><x-ui.icon name="plus" /> {{ __('Add a new institution') }}</x-ui.button></x-slot:action>
                </x-ui.empty>
            @else
                <ul class="divide-y divide-border-primary rounded-card border border-border-primary bg-background-surface shadow-card">
                    @foreach ($institutions as $institution)
                        <li wire:key="{{ $institution->id }}" class="flex flex-wrap items-center gap-x-4 px-5 py-3 text-sm">
                            <span class="min-w-48 flex-1">
                                <span class="font-medium">{{ $institution->name }}</span>
                                <span class="block text-text-muted">{{ Labels::value('type', $institution->type) }} · {{ collect([$institution->location->city, Countries::name($institution->location->country)])->filter()->join(', ') }}</span>
                            </span>
                            <x-ui.button variant="link" :href="route('contribute.correct', $institution->slug)" aria-label="{{ __('Correct :name', ['name' => $institution->name]) }}">{{ __('Suggest a correction') }}</x-ui.button>
                        </li>
                    @endforeach
                </ul>
                @if ($institutions->hasMorePages())
                    <p class="text-sm text-text-muted">{{ __('More were found. Type more of the name.') }}</p>
                @endif
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <p class="text-sm text-text-muted">{{ __('Not in the list?') }}</p>
                    <x-ui.button :href="route('contribute.create', ['name' => $term])"><x-ui.icon name="plus" /> {{ __('Add a new institution') }}</x-ui.button>
                </div>
            @endif
        @endif
    </div>
</div>
