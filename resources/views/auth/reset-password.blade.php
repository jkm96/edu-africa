<x-layouts.base :title="__('Set password')" width="max-w-md">
    <x-ui.card>
        <form method="post" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-ui.field name="email" type="email" :label="__('Email')" :value="old('email', $request->query('email'))" autocomplete="username" required />
            <x-ui.field name="password" type="password" :label="__('New password')" :hint="__('At least 12 characters, with letters and numbers.')" autocomplete="new-password" required />
            <x-ui.field name="password_confirmation" type="password" :label="__('Repeat the password')" autocomplete="new-password" required />
            <x-ui.button type="submit">{{ __('Save password') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.base>
