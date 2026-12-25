@use('App\Utils\Labels')
@use('App\Utils\Enums\{AccreditationStatus, InstitutionType, OwnershipType}')

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2"><x-ui.field wire:model="form.data.name" :label="Labels::field('name')" required /></div>
    <x-ui.field type="select" wire:model="form.data.type" :label="Labels::field('type')" :options="Labels::options('type', InstitutionType::class)" :blank="__('Choose')" required />
    <x-ui.field type="select" wire:model="form.data.ownership_type" :label="Labels::field('ownership_type')" :options="Labels::options('ownership_type', OwnershipType::class)" :blank="__('Choose')" required />
    <x-ui.field type="select" wire:model="form.data.accreditation_status" :label="Labels::field('accreditation_status')" :options="Labels::options('accreditation_status', AccreditationStatus::class)" :blank="__('Not given')" />
    <x-ui.field wire:model="form.data.accreditation_body" :label="Labels::field('accreditation_body')" />
    <x-ui.field type="date" wire:model="form.data.accreditation_expires_on" :label="Labels::field('accreditation_expires_on')" />
    <x-ui.field wire:model="form.data.founded_year" inputmode="numeric" :label="Labels::field('founded_year')" :hint="__('A year, such as 1970')" />
    <x-ui.field type="url" wire:model="form.data.website_url" :label="Labels::field('website_url')" placeholder="https://" />
    <x-ui.field type="email" wire:model="form.data.email" :label="Labels::field('email')" />
    <x-ui.field type="tel" wire:model="form.data.phone" :label="Labels::field('phone')" />
    <x-ui.field type="url" wire:model="form.data.logo_url" :label="Labels::field('logo_url')" placeholder="https://" />
</div>
