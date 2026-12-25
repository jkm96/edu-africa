<x-layouts.base :title="__('Confirm it is you')" width="max-w-md">
    <x-ui.card>
        <form method="post" action="{{ route('password.confirm.store') }}" class="space-y-4">
            @csrf
            <p class="text-sm">{{ __('Enter your password to continue.') }}</p>
            <x-ui.field name="password" type="password" :label="__('Password')" autocomplete="current-password" required />
            <x-ui.button type="submit" class="w-full">{{ __('Continue') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.base>
