@php($user = auth('admin')->user())

<x-layouts.base :title="__('Two-factor authentication')" width="max-w-md">
    @if ($user->two_factor_confirmed_at)
        <x-ui.notice tone="success">{{ __('Two-factor authentication is on.') }}</x-ui.notice>
        <x-ui.card :title="__('Recovery codes')">
            <p class="mb-3 text-sm">{{ __('Each code works once if you lose your phone. Keep them somewhere safe.') }}</p>
            <ul class="mb-4 space-y-1 font-mono text-sm">
                @foreach ($user->recoveryCodes() as $code)
                    <li>{{ $code }}</li>
                @endforeach
            </ul>
            <div class="flex flex-wrap gap-3">
                <x-ui.button :href="route('admin.two-factor.codes')">{{ __('Download codes') }}</x-ui.button>
                <form method="post" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                    @csrf
                    <x-ui.button type="submit" variant="secondary">{{ __('Make new codes') }}</x-ui.button>
                </form>
            </div>
        </x-ui.card>
        <x-ui.card :title="__('New phone')">
            <p class="mb-3 text-sm">{{ __('This removes the old phone and its recovery codes. Then set up the new one right away.') }}</p>
            <form method="post" action="{{ route('two-factor.disable') }}" x-data x-on:submit="confirm($el.dataset.question) || $event.preventDefault()" data-question="{{ __('Remove two-factor authentication from the old phone?') }}">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="danger">{{ __('Move to a new phone') }}</x-ui.button>
            </form>
        </x-ui.card>
        <x-ui.button variant="secondary" :href="route('admin.dashboard')">{{ __('Go to the admin panel') }}</x-ui.button>
    @elseif ($user->two_factor_secret)
        <x-ui.card>
            <p class="mb-3 text-sm">{{ __('Scan this with an authenticator app, then enter the code it shows.') }}</p>
            <div class="inline-block rounded bg-white p-3">{!! $user->twoFactorQrCodeSvg() !!}</div>
            <p class="my-3 text-sm">{{ __('Or enter this key:') }} <code class="break-all">{{ decrypt($user->two_factor_secret) }}</code></p>
            <form method="post" action="{{ route('two-factor.confirm') }}" class="space-y-4">
                @csrf
                <x-ui.field name="code" :label="__('Code')" inputmode="numeric" autocomplete="one-time-code" required />
                @foreach ($errors->confirmTwoFactorAuthentication->all() as $error)
                    <p class="text-sm text-text-danger" role="alert">{{ $error }}</p>
                @endforeach
                <x-ui.button type="submit">{{ __('Turn on') }}</x-ui.button>
            </form>
        </x-ui.card>
    @else
        <x-ui.card>
            <p class="mb-4 text-sm">{{ __('Moderators need a second step to sign in. You need an authenticator app on your phone.') }}</p>
            <form method="post" action="{{ route('two-factor.enable') }}">
                @csrf
                <x-ui.button type="submit">{{ __('Set up') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endif
</x-layouts.base>
