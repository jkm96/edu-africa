@props(['programs'])

<div class="space-y-4">
    @foreach ($programs as $index => $program)
        <fieldset wire:key="program-{{ $index }}" class="rounded-card border border-border-primary bg-background-surface p-5">
            <legend class="px-1 text-sm font-semibold">{{ __('Program :number', ['number' => $index + 1]) }}</legend>
            <x-institution.program :path="'form.data.programs.'.$index" />
            <x-ui.button class="mt-4" variant="danger" wire:click="removeProgram({{ $index }})">{{ __('Remove this program') }}</x-ui.button>
        </fieldset>
    @endforeach
    <x-ui.button variant="secondary" wire:click="addProgram"><x-ui.icon name="plus" /> {{ __('Add a program') }}</x-ui.button>
</div>
