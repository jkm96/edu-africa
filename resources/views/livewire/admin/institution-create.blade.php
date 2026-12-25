@use('App\Utils\Labels')

<x-slot:description>{{ __('This is published at once, without review.') }}</x-slot>

<form wire:submit="save" class="space-y-6">
    <x-ui.card :title="__('Institution')"><x-institution.details /></x-ui.card>
    <x-ui.card :title="__('Location')"><x-institution.location /></x-ui.card>
    <x-ui.card :title="__('Programs')"><x-institution.programs :programs="$form->data['programs']" /></x-ui.card>
    <x-ui.card><x-ui.field type="url" wire:model="form.source_url" :label="Labels::field('source_url')" placeholder="https://" /></x-ui.card>
    @if ($errors->any())
        <p class="text-sm text-text-danger" role="alert">{{ __('Some fields need your attention.') }}</p>
    @endif
    <x-ui.button type="submit">{{ __('Save') }}</x-ui.button>
</form>
