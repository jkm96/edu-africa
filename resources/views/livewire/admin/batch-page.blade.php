<div class="space-y-6" wire:poll.10s.visible>
    <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        @foreach ($counts as $status => $count)
            <div class="rounded-card border border-border-primary bg-background-surface p-4 shadow-card">
                <dt class="text-sm text-text-muted">{{ __("panel.status.$status") }}</dt>
                <dd class="mt-1 text-2xl font-semibold">{{ $count }}</dd>
            </div>
        @endforeach
    </dl>

    @if ($flagged)
        <x-ui.notice>{{ __('Flagged rows are not approved with the batch:') }} {{ $flagged }}</x-ui.notice>
    @endif

    <div class="flex flex-wrap gap-3">
        <x-ui.button variant="secondary" :href="route('admin.queue', ['f' => ['status' => 'pending', 'batch_id' => $batch]])">{{ __('Review one by one') }}</x-ui.button>
        @if ($counts['pending'] ?? 0)
            <x-ui.button wire:click="start('approve')">{{ __('Approve the rest') }}</x-ui.button>
            <x-ui.button variant="danger" wire:click="start('reject')">{{ __('Reject the rest') }}</x-ui.button>
        @endif
        @if ($counts['approved'] ?? 0)
            <x-ui.button variant="danger" wire:click="start('revert')">{{ __('Undo the batch') }}</x-ui.button>
        @endif
    </div>

    @if (count($failed))
        <x-ui.table :caption="__('Failed rows')">
            <x-slot:head><tr><th scope="col">{{ __('Submission') }}</th><th scope="col">{{ __('Problem') }}</th></tr></x-slot:head>
            @foreach ($failed as $row)
                <tr wire:key="{{ $row->reference }}">
                    <td><a class="text-primary underline" href="{{ route('admin.submission', $row->reference) }}">…{{ substr($row->reference, -6) }}</a></td>
                    <td>{{ $row->last_error }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif

    <x-ui.modal wire:model="confirming" :title="['approve' => __('Approve the rest'), 'reject' => __('Reject the rest'), 'revert' => __('Undo the batch')][$action] ?? ''">
        @if ($preview)
            <p class="text-sm">{{ __('Will change: :count. Left alone: :skipped.', ['count' => $preview['would_process'], 'skipped' => $preview['would_skip']]) }}</p>
        @endif
        <form wire:submit="confirm" class="space-y-4">
            @if ($action === 'reject')
                <x-ui.field type="textarea" wire:model="reason" :label="__('Reason')" :hint="__('The submitter will see this.')" maxlength="500" required />
            @endif
            <x-ui.button type="submit" :variant="$action === 'approve' ? 'primary' : 'danger'">{{ __('Continue') }}</x-ui.button>
        </form>
    </x-ui.modal>
</div>
