@use('App\Utils\Countries')

<div class="space-y-4" x-data="{ selected: @entangle('selected') }">
    <div class="flex gap-x-6 overflow-x-auto border-b border-border-primary" role="group" aria-label="{{ __('Status') }}">
        @foreach ($tabs as $status => [$label, $count])
            @php($current = ($filters['status'] ?? '') === $status)
            <button type="button" wire:key="tab-{{ $status ?: 'all' }}" wire:click="$set('filters.status', '{{ $status }}')" aria-pressed="{{ $current ? 'true' : 'false' }}" @class(['inline-flex min-h-10 cursor-pointer items-center gap-2 border-b-2 text-sm whitespace-nowrap', $current ? 'border-primary font-semibold text-primary' : 'border-transparent text-text-muted hover:text-text-primary'])>
                {{ $label }}
                <span class="rounded-full bg-background-elevated px-2 py-0.5 text-xs font-medium text-text-primary">{{ number_format($count) }}</span>
            </button>
        @endforeach
    </div>

    <x-ui.card>
        <div class="grid grid-cols-2 items-end gap-4 sm:grid-cols-3 lg:grid-cols-6">
            <x-ui.field type="select" wire:model.live="filters.status" :label="__('Status')" :options="__('panel.status')" :blank="__('All')" />
            <x-ui.field type="select" wire:model.live="filters.kind" :label="__('Kind')" :options="__('panel.kind')" :blank="__('All')" />
            <x-ui.field type="select" wire:model.live="filters.flag" :label="__('Flag')" :options="__('panel.flag')" :blank="__('All')" />
            <x-ui.field type="select" wire:model.live="filters.country" :label="__('Country')" :options="Countries::NAMES" :blank="__('All')" />
            <x-ui.field type="search" wire:model.live.debounce.400ms="filters.submitter" :label="__('Sender\'s email')" />
            <x-ui.button variant="secondary" wire:click="clearFilters">{{ __('Clear') }}</x-ui.button>
        </div>
        @if ($filters['batch_id'] ?? null)
            <p class="mt-3 text-sm">{{ __('Showing one batch only.') }}</p>
        @endif
    </x-ui.card>

    @if (! $submissions || $submissions->isEmpty())
        <x-ui.empty>{{ __('No submissions match.') }}</x-ui.empty>
    @else
        @if ($waiting)
            <div class="z-10 flex md:sticky md:top-2 flex-wrap items-center gap-3 rounded-card border border-border-primary bg-background-surface p-3 shadow-card">
                <x-ui.button variant="secondary" x-on:click="selected = [...new Set([...selected, ...{{ \Illuminate\Support\Js::from($submissions->pluck('reference')) }}])].slice(0, 100)">{{ __('Select this page') }}</x-ui.button>
                <x-ui.button variant="secondary" x-on:click="selected = []" x-bind:disabled="! selected.length">{{ __('Select none') }}</x-ui.button>
                <span class="text-sm" aria-live="polite"><span x-text="selected.length"></span> {{ __('selected, 100 at most') }}</span>
                <x-ui.button x-bind:disabled="! selected.length" wire:click="start('approve')">{{ __('Approve selected') }}</x-ui.button>
                <x-ui.button variant="danger" x-bind:disabled="! selected.length" wire:click="start('reject')">{{ __('Reject selected') }}</x-ui.button>
            </div>
        @endif

        <x-ui.table :caption="__('Submissions')">
            <x-slot:head>
                <tr>
                    @if ($waiting)<th scope="col"><span class="sr-only">{{ __('Select') }}</span></th>@endif
                    <th scope="col">{{ __('Institution') }}</th>
                    <th scope="col">{{ __('Kind') }}</th>
                    <th scope="col">{{ __('Country') }}</th>
                    <th scope="col">{{ __('Sender') }}</th>
                    <th scope="col">{{ __('Sent') }}</th>
                    <th scope="col">{{ $waiting ? __('Flags') : __('Status') }}</th>
                </tr>
            </x-slot:head>
            @foreach ($submissions as $submission)
                @php($name = $submission->payload['name'] ?? $submission->institution?->name ?? $submission->reference)
                <tr wire:key="{{ $submission->reference }}">
                    @if ($waiting)
                        <td><input type="checkbox" class="size-5 accent-primary" value="{{ $submission->reference }}" x-model="selected" aria-label="{{ __('Select :name', ['name' => $name]) }}"></td>
                    @endif
                    <td><a class="font-medium text-primary underline" href="{{ route('admin.submission', $submission) }}">{{ $name }}</a></td>
                    <td>{{ __("panel.kind.{$submission->kind->value}") }}</td>
                    <td>{{ Countries::name($submission->payload['location']['country'] ?? $submission->institution?->location?->country) ?? '–' }}</td>
                    <td class="break-all">{{ $submission->senderEmail() }}</td>
                    <td class="whitespace-nowrap"><time datetime="{{ $submission->created_at->toIso8601String() }}">{{ $submission->created_at->diffForHumans() }}</time></td>
                    <td>
                        @if (! $waiting)
                            <x-ui.status :status="$submission->status" />
                        @elseif ($submission->checked_at === null)
                            <x-ui.badge>{{ __('Not checked yet') }}</x-ui.badge>
                        @endif
                        @if ($waiting)
                            @foreach ($submission->flags ?? [] as $flag)
                                <x-ui.badge tone="warning">{{ __("panel.flag.$flag") }}</x-ui.badge>
                            @endforeach
                            @if ($submission->last_error)
                                <x-ui.badge tone="danger">{{ __('Failed') }}</x-ui.badge>
                            @endif
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        {{ $submissions->links() }}
    @endif

    <x-ui.modal wire:model="reviewing" :title="$action === 'approve' ? __('Approve selected') : __('Reject selected')">
        @if (! $finished)
            @if ($action === 'reject')
                <x-ui.field type="textarea" wire:model="reason" :label="__('Reason')" :hint="__('The submitters will see this.')" maxlength="500" required />
            @else
                <x-ui.checkbox wire:model.live="includeFlagged">{{ __('Also approve flagged submissions. I have looked at each of them.') }}</x-ui.checkbox>
            @endif
            @error('selected')<x-ui.notice tone="danger">{{ $message }}</x-ui.notice>@enderror
        @endif

        @if ($result)
            <x-ui.notice :tone="$finished ? 'success' : 'neutral'">
                @foreach ($result['summary'] as $outcome => $count)
                    <p>{{ __("panel.outcome.$outcome") }}: {{ $count }}</p>
                @endforeach
            </x-ui.notice>
            @php($problems = array_filter($result['results'], fn ($item) => $item['reason'] !== null))
            @if ($problems)
                <ul class="max-h-60 space-y-1 overflow-y-auto text-sm">
                    @foreach ($problems as $item)
                        <li><a class="text-primary underline" href="{{ route('admin.submission', $item['reference']) }}">…{{ substr($item['reference'], -6) }}</a> {{ $item['reason'] }}</li>
                    @endforeach
                </ul>
            @endif
        @endif

        <div class="flex flex-wrap gap-3">
            @if ($finished)
                <x-ui.button x-on:click="$wire.reviewing = false">{{ __('Close') }}</x-ui.button>
            @elseif ($result)
                <x-ui.button :variant="$action === 'reject' ? 'danger' : 'primary'" wire:click="confirm">{{ $action === 'approve' ? __('Approve now') : __('Reject now') }}</x-ui.button>
            @else
                <x-ui.button wire:click="preview">{{ __('Preview') }}</x-ui.button>
            @endif
        </div>
    </x-ui.modal>
</div>
