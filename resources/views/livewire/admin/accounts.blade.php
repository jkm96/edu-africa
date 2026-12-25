<div class="space-y-4">
    <nav aria-label="{{ __('Users') }}" class="flex gap-x-6 border-b border-border-primary">
        <x-layouts.nav-link :href="route('admin.team')" :active="$isTeam">{{ __('Team') }}</x-layouts.nav-link>
        <x-layouts.nav-link :href="route('admin.contributors')" :active="! $isTeam">{{ __('Contributors') }}</x-layouts.nav-link>
    </nav>

    <x-ui.card>
    <div class="grid items-end gap-4 sm:grid-cols-3">
        <x-ui.field type="search" wire:model.live.debounce.400ms="search" :label="__('Search')" />
        <x-ui.field type="select" wire:model.live="role" :label="__('Role')" :options="$roles" :blank="__('All')" />
        @if ($isTeam)
            <x-ui.button class="sm:justify-self-end" wire:click="$set('inviting', true)"><x-ui.icon name="plus" /> {{ __('Invite a moderator') }}</x-ui.button>
        @endif
    </div>
    </x-ui.card>

    @if (! $accounts || $accounts->isEmpty())
        <x-ui.empty>{{ __('No users match.') }}</x-ui.empty>
    @else
        <x-ui.table :caption="$isTeam ? __('Team') : __('Contributors')">
            <x-slot:head>
                <tr>
                    <th scope="col">{{ __('Email') }}</th>
                    <th scope="col">{{ __('Role') }}</th>
                    @if ($isTeam)<th scope="col">{{ __('Two-factor') }}</th>@endif
                    <th scope="col">{{ __('Submissions') }}</th>
                    <th scope="col">{{ __('API tokens') }}</th>
                    <th scope="col"><span class="sr-only">{{ __('Action') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($accounts as $account)
                <tr wire:key="{{ $account->id }}">
                    <td class="break-all">{{ $account->email }} @if ($account->isDisabled())<x-ui.badge tone="danger">{{ __('Disabled') }}</x-ui.badge>@endif</td>
                    <td>{{ $roles[$account->role->value] }}</td>
                    @if ($isTeam)<td><x-ui.badge :tone="$account->hasEnabledTwoFactorAuthentication() ? 'success' : 'warning'">{{ $account->hasEnabledTwoFactorAuthentication() ? __('On') : __('Not set up') }}</x-ui.badge></td>@endif
                    <td class="tabular-nums">{{ $account->submissions_count }}</td>
                    <td class="tabular-nums">{{ $account->tokens_count }}</td>
                    <td><x-ui.button variant="link" wire:click="manage({{ $account->id }})" aria-label="{{ __('Manage :name', ['name' => $account->email]) }}">{{ __('Manage') }}</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
        {{ $accounts->links() }}
    @endif

    @if ($isTeam)
    <x-ui.modal wire:model="inviting" :title="__('Invite a moderator')">
        <form wire:submit="invite" class="space-y-4">
            <x-ui.field type="email" wire:model="inviteEmail" :label="__('Email')" required />
            <x-ui.field type="select" wire:model="inviteRole" :label="__('Role')" :options="$roles" />
            <x-ui.button type="submit">{{ __('Send invitation') }}</x-ui.button>
        </form>
    </x-ui.modal>
    @endif

    <x-ui.modal wire:model.live="managing" :title="$target->email ?? ''">
        @if ($target)
            <form wire:submit="changeRole" class="space-y-3">
                <x-ui.field type="select" wire:model="newRole" :label="__('Role')" :options="$roles" :hint="__('A new role signs the person out and revokes their API tokens.')" />
                <x-ui.button type="submit" variant="secondary">{{ __('Change role') }}</x-ui.button>
            </form>

            <hr class="border-border-primary">
            <form wire:submit="issueToken" class="space-y-3">
                <h3 class="text-sm font-semibold">{{ __('API tokens') }} ({{ $target->tokens_count }})</h3>
                @if ($token)
                    <x-ui.notice tone="success">
                        <p>{{ __('Copy the token now. It is not shown again.') }}</p>
                        <code class="mt-1 block select-all break-all">{{ $token }}</code>
                    </x-ui.notice>
                @endif
                <x-ui.field wire:model="tokenName" :label="__('Name')" :hint="__('What the token is for')" />
                <x-ui.field type="number" wire:model="tokenDays" min="1" max="365" :label="__('Valid for days')" />
                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="submit" variant="secondary">{{ __('Issue token') }}</x-ui.button>
                    @if ($target->tokens_count)
                        <x-ui.button variant="danger" wire:click="revokeTokens" wire:confirm="{{ __('Revoke all API tokens of this person?') }}">{{ __('Revoke all') }}</x-ui.button>
                    @endif
                </div>
            </form>

            <hr class="border-border-primary">
            <div class="flex flex-wrap gap-3">
                @if ($isTeam && $target->two_factor_secret)
                    <x-ui.button variant="danger" wire:click="resetTwoFactor" wire:confirm="{{ __('Remove two-factor authentication? Only do this if you are sure who is asking.') }}">{{ __('Reset two-factor') }}</x-ui.button>
                @endif
                @if ($target->isDisabled())
                    <x-ui.button variant="secondary" wire:click="setDisabled(false)">{{ __('Enable account') }}</x-ui.button>
                @else
                    <x-ui.button variant="danger" wire:click="setDisabled(true)" wire:confirm="{{ __('Disable this account? The person is signed out at once.') }}">{{ __('Disable account') }}</x-ui.button>
                @endif
            </div>
        @endif
    </x-ui.modal>
</div>
