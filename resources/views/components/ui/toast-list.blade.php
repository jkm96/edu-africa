{{-- `place` is "page" or the name of the modal around it. --}}
@props(['place'])

<div x-data wire:ignore data-toasts="{{ $place }}" class="pointer-events-none fixed inset-x-4 top-4 z-50 flex flex-col items-end gap-2" aria-live="polite">
    <template x-for="toast in $store.toasts.shownIn($root.dataset.toasts)" :key="toast.id">
        <div class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg border px-4 py-3 text-sm shadow-lg"
             :class="toast.type === 'error' ? 'border-text-danger bg-background-danger text-text-danger' : 'border-text-success bg-background-success text-text-success'">
            <p class="flex-1" x-text="toast.message"></p>
            <button type="button" x-on:click="$store.toasts.remove(toast.id)" class="min-w-6 cursor-pointer text-lg leading-none" aria-label="{{ __('Dismiss') }}">&times;</button>
        </div>
    </template>
</div>
