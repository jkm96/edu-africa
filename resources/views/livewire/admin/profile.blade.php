<div class="max-w-xl space-y-6">
    <x-ui.card :title="__('Your details')">
        <form wire:submit="saveName" class="space-y-4">
            <x-ui.field wire:model="name" :label="__('Name')" autocomplete="name" maxlength="255" required />
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                <dt class="text-text-muted">{{ __('Email') }}</dt>
                <dd class="break-all">{{ $user->email }}</dd>
                <dt class="text-text-muted">{{ __('Role') }}</dt>
                <dd>{{ __("panel.role.{$user->role->value}") }}</dd>
            </dl>
            <x-ui.button type="submit">{{ __('Save') }}</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card :title="__('Password')">
        <form wire:submit="changePassword" class="space-y-4">
            <input type="hidden" autocomplete="username" value="{{ $user->email }}">
            <x-ui.field type="password" wire:model="currentPassword" :label="__('Current password')" autocomplete="current-password" required />
            <x-ui.field type="password" wire:model="password" :label="__('New password')" :hint="__('At least 12 characters, with letters and numbers.')" autocomplete="new-password" required />
            <x-ui.field type="password" wire:model="password_confirmation" :label="__('Repeat the new password')" autocomplete="new-password" required />
            <p class="text-sm text-text-muted">{{ __('This signs you out everywhere else and revokes your API tokens.') }}</p>
            <x-ui.button type="submit">{{ __('Change password') }}</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card :title="__('Security')">
        <p class="mb-4 text-sm">{{ __('See your recovery codes or move two-factor authentication to a new phone.') }}</p>
        <div class="flex flex-wrap gap-3">
            <x-ui.button variant="secondary" :href="route('admin.two-factor')">{{ __('Two-factor authentication') }}</x-ui.button>
            <x-ui.button variant="danger" wire:click="signOutElsewhere" wire:confirm="{{ __('Sign out everywhere else? This also revokes your API tokens.') }}">{{ __('Sign out everywhere else') }}</x-ui.button>
        </div>
    </x-ui.card>
</div>
