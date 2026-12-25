@use('App\Utils\Countries')

<div class="space-y-4">
    <p>{{ __('Search first. If the institution is listed, correct it. If not, add it.') }}</p>
    <x-ui.field type="search" wire:model.live.debounce.400ms="search" :label="__('Name of the institution')" autofocus />

    <div aria-live="polite" class="space-y-4">
        @if ($institutions !== null)
            @if ($institutions->isEmpty())
                <p class="text-sm">{{ __('Nothing found for ":term".', ['term' => $term]) }}</p>
            @else
                <ul class="divide-y divide-border-primary rounded-lg border border-border-primary bg-background-surface">
                    @foreach ($institutions as $institution)
                        <li wire:key="{{ $institution->id }}" class="flex flex-wrap items-center gap-x-4 px-4 py-2 text-sm">
                            <span class="flex-1">
                                <span class="font-medium">{{ $institution->name }}</span>
                                <span class="block text-text-muted">{{ collect([$institution->location->city, Countries::name($institution->location->country)])->filter()->join(', ') }}</span>
                            </span>
                            <x-ui.button variant="link" :href="route('contribute.correct', $institution->slug)" aria-label="{{ __('Correct :name', ['name' => $institution->name]) }}">{{ __('Suggest a correction') }}</x-ui.button>
                        </li>
                    @endforeach
                </ul>
                @if ($institutions->hasMorePages())
                    <p class="text-sm text-text-muted">{{ __('More were found. Type more of the name.') }}</p>
                @endif
            @endif
            <x-ui.button :href="route('contribute.create', ['name' => $term])">{{ __('Add a new institution') }}</x-ui.button>
        @endif
    </div>
</div>
