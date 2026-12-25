{{-- A native dialog bound to a boolean Livewire property: focus stays inside and Escape closes it. --}}
@props(['title'])

@php($model = $attributes->wire('model')->value())

<dialog
    x-data="{ open: @entangle($model).live }"
    x-init="$store.toasts.modal('{{ $model }}', open); $watch('open', open => $store.toasts.modal('{{ $model }}', open))"
    x-effect="open ? ($el.open || $el.showModal()) : $el.close()"
    x-on:close="open = false"
    wire:ignore.self
    aria-labelledby="modal-{{ $model }}"
    class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-card border border-border-primary bg-background-surface p-0 text-text-primary backdrop:bg-black/60"
>
    <div class="flex items-center justify-between gap-4 border-b border-border-primary px-5 py-3">
        <h2 id="modal-{{ $model }}" class="text-base font-semibold">{{ $title }}</h2>
        <button type="button" x-on:click="open = false" class="min-h-10 min-w-10 cursor-pointer text-xl" aria-label="{{ __('Close') }}">&times;</button>
    </div>
    <div class="space-y-4 p-5">{{ $slot }}</div>
    <x-ui.toast-list :place="$model" />
</dialog>
