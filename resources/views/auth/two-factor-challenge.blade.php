<x-layouts.base :title="__('Enter your code')" width="max-w-md">
    <x-slot:aside>
        <h2 class="font-semibold text-text-primary">{{ __('For moderators and admins') }}</h2>
        <p class="mt-2">{{ __('Signing in takes two steps: your password, then a code from your authenticator app. This protects the published data if a password leaks.') }}</p>
        <p class="mt-4">{{ __('Want to add or correct an institution? You need no staff account.') }} <a class="text-primary underline underline-offset-2" href="{{ route('contribute.home') }}">{{ __('Contribute') }}</a></p>
    </x-slot:aside>
    <x-ui.card>
        <form method="post" action="{{ route('two-factor.login.store') }}" class="space-y-4">
            @csrf
            <x-ui.field name="code" :label="__('Code from your app')" inputmode="numeric" autocomplete="one-time-code" autofocus />
            <x-ui.button type="submit" class="w-full">{{ __('Sign in') }}</x-ui.button>
        </form>
    </x-ui.card>
    <details class="text-sm">
        <summary class="cursor-pointer py-2 text-primary">{{ __('Use a recovery code instead') }}</summary>
        <form method="post" action="{{ route('two-factor.login.store') }}" class="mt-2 space-y-4">
            @csrf
            <x-ui.field name="recovery_code" :label="__('Recovery code')" autocomplete="off" />
            <x-ui.button type="submit" variant="secondary">{{ __('Sign in') }}</x-ui.button>
        </form>
    </details>
</x-layouts.base>
