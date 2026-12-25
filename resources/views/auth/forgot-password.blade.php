<x-layouts.base :title="__('Reset password')" width="max-w-md">
    @if (session('status'))
        <x-ui.notice tone="success">{{ __('If this address belongs to a moderator, a link is on its way.') }}</x-ui.notice>
    @endif
    <x-ui.card>
        <form method="post" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <x-ui.field name="email" type="email" :label="__('Email')" :value="old('email')" autocomplete="username" required />
            <x-ui.button type="submit">{{ __('Send reset link') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.base>
