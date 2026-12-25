<x-layouts.base :title="__('Moderator sign-in')" :description="__('Review submissions and manage the catalogue.')" width="max-w-md">
    <x-slot:aside>
        <h2 class="font-semibold text-text-primary">{{ __('For moderators and admins') }}</h2>
        <p class="mt-2">{{ __('Signing in takes two steps: your password, then a code from your authenticator app. This protects the published data if a password leaks.') }}</p>
        <p class="mt-4">{{ __('Want to add or correct an institution? You need no staff account.') }} <a class="text-primary underline underline-offset-2" href="{{ route('contribute.home') }}">{{ __('Contribute') }}</a></p>
    </x-slot:aside>
    @if (session('status'))
        <x-ui.notice tone="success">{{ session('status') }}</x-ui.notice>
    @endif
    <x-ui.card>
        <form method="post" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-ui.field name="email" type="email" :label="__('Email')" :value="old('email')" autocomplete="username" required />
            <x-ui.field name="password" type="password" :label="__('Password')" autocomplete="current-password" required />
            <x-ui.button type="submit" class="w-full">{{ __('Sign in') }}</x-ui.button>
        </form>
    </x-ui.card>
    <p class="text-sm"><a class="text-primary underline" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a></p>
</x-layouts.base>
