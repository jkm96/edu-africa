@php
    $flashes = collect(['success', 'error'])->filter(fn ($type) => session()->has($type))
        ->map(fn ($type) => ['type' => $type, 'message' => session($type)])->values();
@endphp

<div
    x-data="{
        toasts: [], next: 0,
        add(toast) { const id = this.next++; this.toasts.push({ ...toast, id }); if (toast.type !== 'error') setTimeout(() => this.remove(id), 6000) },
        remove(id) { this.toasts = this.toasts.filter(toast => toast.id !== id) },
    }"
    x-init="{{ \Illuminate\Support\Js::from($flashes) }}.forEach(toast => add(toast))"
    x-on:global-toast.window="add($event.detail.details)"
    class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-end gap-2"
    aria-live="polite"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg border px-4 py-3 text-sm shadow-lg"
             :class="toast.type === 'error' ? 'border-text-danger bg-background-danger text-text-danger' : 'border-text-success bg-background-success text-text-success'">
            <p class="flex-1" x-text="toast.message"></p>
            <button type="button" x-on:click="remove(toast.id)" class="min-w-6 cursor-pointer text-lg leading-none" aria-label="{{ __('Dismiss') }}">&times;</button>
        </div>
    </template>
</div>
