<x-layouts.base :title="__('Moderator sign-in')" width="max-w-md">
    @if (session('status'))
        <x-ui.notice tone="success">{{ session('status') }}</x-ui.notice>
    @endif
    <x-ui.card>
        <form method="post" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-ui.field name="email" type="email" :label="__('Email')" :value="old('email')" autocomplete="username" required />
            <x-ui.field name="password" type="password" :label="__('Password')" autocomplete="current-password" required />
            <x-ui.button type="submit">{{ __('Sign in') }}</x-ui.button>
        </form>
    </x-ui.card>
    <p class="text-sm"><a class="text-primary underline" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a></p>
</x-layouts.base>
