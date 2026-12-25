@if (request()->routeIs('admin.invitation'))
    <x-layouts.error code="403" :title="__('This invitation does not work')">
        <p>{{ __('It is incomplete, older than three days or already used. If you have a password, sign in. Otherwise ask an admin for a new invitation.') }}</p>
        <x-slot:actions><x-ui.button :href="route('login')">{{ __('Sign in') }}</x-ui.button></x-slot:actions>
    </x-layouts.error>
@elseif ($exception instanceof \Illuminate\Routing\Exceptions\InvalidSignatureException)
    <x-layouts.error code="403" :title="__('This link does not work')">
        <p>{{ __('It is incomplete or older than 48 hours. Open the link exactly as it is in the email, or send your submission again.') }}</p>
        <x-slot:actions><x-ui.button :href="route('contribute.home')">{{ __('Submit again') }}</x-ui.button></x-slot:actions>
    </x-layouts.error>
@else
    <x-layouts.error code="403" :title="__('You do not have access to this page')">
        <p>{{ __('Your account is not allowed to open it.') }}</p>
    </x-layouts.error>
@endif
