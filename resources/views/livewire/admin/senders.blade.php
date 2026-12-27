<div class="space-y-4">
    <x-layouts.user-tabs current="admin.senders" />

    <x-ui.card>
        <div class="grid items-end gap-4 sm:grid-cols-3">
            <x-ui.field type="search" wire:model.live.debounce.400ms="search" :label="__('Email')" />
            <p class="text-sm text-text-muted sm:col-span-2">{{ __('Everyone who sent a submission, also without an account. Staff are under Team.') }}</p>
        </div>
    </x-ui.card>

    @if (! $senders || $senders->isEmpty())
        <x-ui.empty>{{ __('No senders match.') }}</x-ui.empty>
    @else
        <x-ui.table :caption="__('Senders')">
            <x-slot:head>
                <tr>
                    <th scope="col">{{ __('Email') }}</th>
                    <th scope="col">{{ __('Account') }}</th>
                    <th scope="col">{{ __('Submissions') }}</th>
                    @foreach (['unverified', 'pending', 'approved', 'rejected'] as $status)
                        <th scope="col">{{ __("panel.status.$status") }}</th>
                    @endforeach
                    <th scope="col">{{ __('Last sent') }}</th>
                    <th scope="col"><span class="sr-only">{{ __('Action') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($senders as $sender)
                <tr wire:key="{{ $sender->email }}">
                    <td class="min-w-56 break-all"><a class="font-medium text-primary underline" href="{{ route('admin.queue', ['f' => ['status' => '', 'submitter' => $sender->email]]) }}">{{ $sender->email }}</a></td>
                    <td>{{ $sender->role ? __("panel.role.{$sender->role}") : __('None') }}</td>
                    <td class="tabular-nums">{{ $sender->total }}</td>
                    @foreach (['unverified', 'pending', 'approved', 'rejected'] as $status)
                        <td class="tabular-nums">{{ $sender->$status }}</td>
                    @endforeach
                    <td class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($sender->last_sent)->diffForHumans() }}</td>
                    <td><x-ui.button variant="link" wire:click="ask('erase', { email: {{ \Illuminate\Support\Js::from($sender->email) }} })" aria-label="{{ __('Erase :name', ['name' => $sender->email]) }}">{{ __('Erase') }}</x-ui.button></td>
                </tr>
            @endforeach
        </x-ui.table>
        {{ $senders->links() }}
    @endif

    <x-legal.remaining :places="$remaining" />
    <x-ui.confirm :question="$this->question" />
</div>
