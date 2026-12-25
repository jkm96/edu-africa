<x-layouts.contribute :title="__('Sign in')">
    <x-ui.card>
        <form method="post" action="{{ route('contribute.sign-in.confirm', $token) }}" class="space-y-4">
            @csrf
            <p class="text-sm">{{ __('Press the button to sign in on this device.') }}</p>
            <x-ui.checkbox name="remember" value="1">{{ __('Keep me signed in on this device for 30 days. Do not use this on a shared device.') }}</x-ui.checkbox>
            <x-ui.button type="submit">{{ __('Sign in') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.contribute>
