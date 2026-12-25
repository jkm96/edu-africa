{{-- Toasts live in one store. They show on the page, or inside the top modal: everything outside an open modal is dimmed and cannot be clicked. --}}
@php
    $flashes = collect(['success', 'error'])->filter(fn ($type) => session()->has($type))
        ->map(fn ($type) => ['type' => $type, 'message' => session($type)])->values();
@endphp

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    document.addEventListener('alpine:init', () => {
        Alpine.store('toasts', {
            items: [], modals: [], next: 0,
            add(toast) {
                const id = this.next++;
                this.items.push({ ...toast, id });
                if (toast.type !== 'error') setTimeout(() => this.remove(id), 6000);
            },
            remove(id) { this.items = this.items.filter(toast => toast.id !== id) },
            modal(name, open) { this.modals = [...this.modals.filter(other => other !== name), ...(open ? [name] : [])] },
            shownIn(place) { return (this.modals.at(-1) ?? 'page') === place ? this.items : [] },
        });
        {{ \Illuminate\Support\Js::from($flashes) }}.forEach(toast => Alpine.store('toasts').add(toast));
        window.addEventListener('global-toast', event => Alpine.store('toasts').add(event.detail.details));
    });
</script>
<x-ui.toast-list place="page" />
