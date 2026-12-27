{{-- For components that use the ErasesContributors trait. --}}
@props(['places'])

<x-ui.modal wire:model="showingRemaining" :title="__('The address still appears elsewhere')">
    <p class="text-sm">{{ __('The person was erased as a contributor. Decide by hand what to do with these:') }}</p>
    <ul class="list-disc space-y-1 ps-5 text-sm">
        @foreach ($places as $place)
            <li>{{ $place }}</li>
        @endforeach
    </ul>
    <p class="text-sm text-text-muted">{{ __('Backups and downloaded files are not checked.') }}</p>
</x-ui.modal>
