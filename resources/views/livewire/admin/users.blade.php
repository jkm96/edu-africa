<div class="space-y-4">
    <div class="grid items-end gap-4 sm:grid-cols-3">
        <x-ui.field type="search" wire:model.live.debounce.400ms="search" :label="__('Search')" />
        <x-ui.field type="select" wire:model.live="role" :label="__('Role')" :options="$roles" :blank="__('All')" />
        <x-ui.button wire:click="$set('inviting', true)">{{ __('Invite a moderator') }}</x-ui.button>
    </div>

    @if (! $users || $users->isEmpty())
        <x-ui.empty>{{ __('No users match.') }}</x-ui.empty>
    @else
        <x-ui.table :caption="__('Users')">
            <x-slot:head>
                <tr>
                    <th scope="col">{{ __('Email') }}</th>
                    <th scope="col">{{ __('Role') }}</th>
                    <th scope="col">{{ __('Two-factor') }}</th>
                    <th scope="col">{{ __('Submissions') }}</th>
                    <th scope="col">{{ __('API tokens') }}</th>
                    <th scope="col"><span class="sr-only">{{ __('Action') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($users as $user)
                <tr wire:key="{{ $user->id }}">
                    <td class="break-all">{{ $user->email }} @if ($user->isDisabled())<x-ui.badge tone="danger">{{ __('Disabled') }}</x-ui.badge>@endif</td>
                    <td>{{ $roles[$user->role->value] }}</td>
                    <td>{{ ! $user->isStaff() ? '–' : ($user->hasEnabledTwoFactorAuthentication() ? __('On') : __('Not set up')) }}</td>
                    <td class="tabular-nums">{{ $user->submissions_count }}</td>
                    <td class="tabular-nums">{{ $user->tokens_count }}</td>
                    <td><x-ui.button variant="link" wire:click="manage({{ $user->id }})" aria-label="{{ __('Manage :name', ['name' => $user->email]) }}">{{ __('Manage') }}</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
        {{ $users->links() }}
    @endif

    <x-ui.modal wire:model="inviting" :title="__('Invite a moderator')">
        <form wire:submit="invite" class="space-y-4">
            <x-ui.field type="email" wire:model="inviteEmail" :label="__('Email')" required />
            <x-ui.field type="select" wire:model="inviteRole" :label="__('Role')" :options="\Illuminate\Support\Arr::only($roles, ['moderator', 'admin'])" />
            <x-ui.button type="submit">{{ __('Send invitation') }}</x-ui.button>
        </form>
    </x-ui.modal>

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
                @if ($target->two_factor_secret)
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
