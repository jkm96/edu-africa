<x-layouts.base :title="__('Set password')" width="max-w-md">
    <x-slot:aside>
        <h2 class="font-semibold text-text-primary">{{ __('For moderators and admins') }}</h2>
        <p class="mt-2">{{ __('Signing in takes two steps: your password, then a code from your authenticator app. This protects the published data if a password leaks.') }}</p>
        <p class="mt-4">{{ __('Want to add or correct an institution? You need no staff account.') }} <a class="text-primary underline underline-offset-2" href="{{ route('contribute.home') }}">{{ __('Contribute') }}</a></p>
    </x-slot:aside>
    <x-ui.card>
        <form method="post" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-ui.field name="email" type="email" :label="__('Email')" :value="old('email', $request->query('email'))" autocomplete="username" required />
            <x-ui.field name="password" type="password" :label="__('New password')" :hint="__('At least 12 characters, with letters and numbers.')" autocomplete="new-password" required />
            <x-ui.field name="password_confirmation" type="password" :label="__('Repeat the password')" autocomplete="new-password" required />
            <x-ui.button type="submit" class="w-full">{{ __('Save password') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.base>
