<div class="space-y-6">
    @if ($checksAreLate)
        <x-ui.notice tone="danger">{{ __('Submissions have waited over 10 minutes for their automatic checks. The queue worker may have stopped.') }}</x-ui.notice>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.kpi :label="__('Waiting for review')" :value="$waiting" :href="route('admin.queue')" />
        <x-ui.kpi :label="__('Flagged')" :value="$flagged" :href="route('admin.queue', ['f' => ['status' => 'pending', 'flagged' => '1']])" />
        <x-ui.kpi :label="__('Failed')" :value="$failed" :href="route('admin.queue', ['f' => ['status' => 'pending', 'failed' => '1']])" />
        <x-ui.kpi :label="__('Email not confirmed')" :value="$unconfirmed" :href="route('admin.queue', ['f' => ['status' => 'unverified']])" />
    </div>

    @if ($unconfirmed)
        <p class="text-sm text-text-muted">{{ __('Submissions can be reviewed once the sender confirms their email address. Otherwise they are deleted after seven days.') }}</p>
    @endif

    @if ($oldest)
        <p class="text-sm">{{ __('The oldest submission arrived :time.', ['time' => $oldest->diffForHumans()]) }}</p>
        <x-ui.button :href="route('admin.queue')">{{ __('Start reviewing') }}</x-ui.button>
    @else
        <x-ui.empty>{{ __('Nothing is waiting for review.') }}</x-ui.empty>
    @endif
</div>
