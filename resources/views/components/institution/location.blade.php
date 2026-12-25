@use('App\Utils\{Countries, Labels}')

<div class="grid gap-4 sm:grid-cols-2">
    <x-ui.field type="select" wire:model="form.data.location.country" :label="Labels::field('location.country')" :options="Countries::NAMES" :blank="__('Choose')" required />
    <x-ui.field wire:model="form.data.location.region" :label="Labels::field('location.region')" />
    <x-ui.field wire:model="form.data.location.city" :label="Labels::field('location.city')" />
    <x-ui.field wire:model="form.data.location.postal_code" :label="Labels::field('location.postal_code')" />
    <x-ui.field wire:model="form.data.location.latitude" inputmode="decimal" :label="Labels::field('location.latitude')" />
    <x-ui.field wire:model="form.data.location.longitude" inputmode="decimal" :label="Labels::field('location.longitude')" />
</div>
