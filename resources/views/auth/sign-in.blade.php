<x-layouts.contribute :title="__('Sign in')">
    @if (session('sent'))
        <x-ui.notice tone="success">{{ session('sent') }}</x-ui.notice>
    @endif
    <x-ui.card>
        <form method="post" action="{{ route('contribute.sign-in') }}" class="space-y-4">
            @csrf
            <p class="text-sm text-text-muted">{{ __('We will email you a link. No password is needed.') }}</p>
            <x-ui.field name="email" type="email" :label="__('Email')" :value="old('email')" autocomplete="email" required />
            <x-legal.email-note />
            <x-ui.bot-trap name="nickname" />
            <x-ui.button type="submit">{{ __('Email me a link') }}</x-ui.button>
        </form>
    </x-ui.card>
    <p class="text-sm"><a class="text-primary underline" href="{{ route('login') }}">{{ __('Moderator sign-in') }}</a></p>
</x-layouts.contribute>
