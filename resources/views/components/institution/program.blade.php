@props(['path'])
@use('App\Utils\Labels')
@use('App\Utils\Enums\{ProgramLevel, ProgramMode}')

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2"><x-ui.field wire:model="{{ $path }}.name" :label="Labels::field('name')" required /></div>
    <x-ui.field type="select" wire:model="{{ $path }}.level" :label="Labels::field('level')" :options="Labels::options('level', ProgramLevel::class)" :blank="__('Choose')" required />
    <x-ui.field type="select" wire:model="{{ $path }}.mode" :label="Labels::field('mode')" :options="Labels::options('mode', ProgramMode::class)" :blank="__('Not given')" />
    <x-ui.field wire:model="{{ $path }}.duration" :label="Labels::field('duration')" :hint="__('For example: 4 years')" />
    <x-ui.field wire:model="{{ $path }}.faculty_or_school" :label="Labels::field('faculty_or_school')" />
    <x-ui.field wire:model="{{ $path }}.tuition_fee" inputmode="decimal" :label="Labels::field('tuition_fee')" />
    <x-ui.field wire:model="{{ $path }}.currency" :label="Labels::field('currency')" :hint="__('For example: KES')" />
    <x-ui.field wire:model="{{ $path }}.language_of_instruction" :label="Labels::field('language_of_instruction')" />
    <div class="sm:col-span-2"><x-ui.field type="textarea" wire:model="{{ $path }}.entry_requirements" :label="Labels::field('entry_requirements')" /></div>
</div>
