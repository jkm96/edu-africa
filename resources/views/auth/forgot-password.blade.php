<x-layouts.base :title="__('Reset password')" width="max-w-md">
    <x-slot:aside>
        <h2 class="font-semibold text-text-primary">{{ __('For moderators and admins') }}</h2>
        <p class="mt-2">{{ __('Signing in takes two steps: your password, then a code from your authenticator app. This protects the published data if a password leaks.') }}</p>
        <p class="mt-4">{{ __('Want to add or correct an institution? You need no staff account.') }} <a class="text-primary underline underline-offset-2" href="{{ route('contribute.home') }}">{{ __('Contribute') }}</a></p>
    </x-slot:aside>
    @if (session('status'))
        <x-ui.notice tone="success">{{ __('If this address belongs to a moderator, a link is on its way.') }}</x-ui.notice>
    @endif
    <x-ui.card>
        <form method="post" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <x-ui.field name="email" type="email" :label="__('Email')" :value="old('email')" autocomplete="username" required />
            <x-ui.button type="submit" class="w-full">{{ __('Send reset link') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.base>
