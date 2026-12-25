@use('App\Utils\{Countries, Labels}')

@php($queue = fn (array $filters) => route('admin.queue', ['f' => $filters]))

<div class="space-y-10">
    @if ($checksAreLate)
        <x-ui.notice tone="danger">{{ __('Submissions have waited over 10 minutes for their automatic checks. The queue worker may have stopped.') }}</x-ui.notice>
    @endif

    <x-ui.section :title="__('Needs attention')">
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <x-ui.kpi :label="__('Waiting for review')" :value="$waiting" icon="clock" :tone="$waiting ? 'warning' : 'neutral'" :href="route('admin.queue')" />
            <x-ui.kpi :label="__('Flagged')" :value="$flagged" icon="flag" :tone="$flagged ? 'warning' : 'neutral'" :href="$queue(['status' => 'pending', 'flagged' => '1'])" />
            <x-ui.kpi :label="__('Failed')" :value="$failed" icon="alert" :tone="$failed ? 'danger' : 'neutral'" :href="$queue(['status' => 'pending', 'failed' => '1'])" />
            <x-ui.kpi :label="__('Email not confirmed')" :value="$unconfirmed" icon="mail" :href="$queue(['status' => 'unverified'])" />
        </div>
        @if ($oldest)
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <x-ui.button :href="route('admin.queue')">{{ __('Start reviewing') }} <x-ui.icon name="arrow" class="rtl:rotate-180" /></x-ui.button>
                <p class="text-sm text-text-muted">{{ __('The oldest submission arrived :time.', ['time' => $oldest->diffForHumans()]) }}</p>
            </div>
        @else
            <p class="flex items-center gap-2 text-sm text-text-muted"><x-ui.icon name="check" class="text-text-success" /> {{ __('Nothing is waiting for review.') }}</p>
        @endif
        @if ($unconfirmed)
            <p class="text-sm text-text-muted">{{ __('Submissions can be reviewed once the sender confirms their email address. Otherwise they are deleted after seven days.') }}</p>
        @endif
    </x-ui.section>

    <x-ui.section :title="__('Review results')">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
            <x-ui.kpi :label="__('panel.status.approved')" :value="$statuses['approved']" icon="check" tone="success" :hint="__(':count in the last 7 days', ['count' => $approvedThisWeek])" :href="$queue(['status' => 'approved'])" />
            <x-ui.kpi :label="__('panel.status.rejected')" :value="$statuses['rejected']" icon="x" tone="danger" :href="$queue(['status' => 'rejected'])" />
            <x-ui.kpi :label="__('panel.status.reverted')" :value="$statuses['reverted']" icon="undo" :hint="__('Approved, then taken back')" :href="$queue(['status' => 'reverted'])" />
            <x-ui.kpi :label="__('panel.status.withdrawn')" :value="$statuses['withdrawn']" :hint="__('By the sender')" :href="$queue(['status' => 'withdrawn'])" />
            <x-ui.kpi :label="__('Approval rate')" :value="$approvalRate === null ? '–' : $approvalRate.'%'" :hint="__('Of approved and rejected')" />
        </div>
    </x-ui.section>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card :title="__('Last 30 days')" class="min-w-0 lg:col-span-2"><x-ui.activity-chart :days="$activity" /></x-ui.card>
        <x-ui.card :title="__('Recent decisions')" class="min-w-0">
            @forelse ($decisions as $decision)
                <div wire:key="{{ $decision->reference }}" class="border-border-primary py-3 text-sm first:pt-0 last:pb-0 not-first:border-t">
                    <div class="flex items-start justify-between gap-3">
                        <a class="min-w-0 font-medium break-words text-primary underline underline-offset-2" href="{{ route('admin.submission', $decision) }}">{{ $decision->payload['name'] ?? $decision->institution->name ?? $decision->reference }}</a>
                        <x-ui.status :status="$decision->status" />
                    </div>
                    <p class="mt-1 text-text-muted">{{ $decision->reviewed_at->diffForHumans() }}, {{ $decision->reviewer->name ?? __('the automatic checks') }}</p>
                </div>
            @empty
                <p class="text-sm text-text-muted">{{ __('No decisions yet.') }}</p>
            @endforelse
        </x-ui.card>
    </div>

    <x-ui.section :title="__('Catalogue')" :description="__('What is published now.')">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
            <x-ui.kpi :label="__('Institutions')" :value="$catalogue['institutions']" :href="route('admin.institutions')" />
            <x-ui.kpi :label="__('Programs')" :value="$catalogue['programs']" />
            <x-ui.kpi :label="__('Countries')" :value="$catalogue['countries']" />
        </div>
        @if ($catalogue['institutions'])
            <div class="grid gap-6 pt-3 md:grid-cols-2 lg:grid-cols-3">
                <x-ui.card :title="__('Institutions by type')"><x-ui.bar-list :items="collect($types)->mapWithKeys(fn ($count, $type) => [Labels::value('type', $type) => $count])->all()" /></x-ui.card>
                <x-ui.card :title="__('Top countries')"><x-ui.bar-list :items="collect($countries)->mapWithKeys(fn ($count, $code) => [Countries::name($code) ?? $code => $count])->all()" /></x-ui.card>
                <x-ui.card :title="__('Data quality')">
                    <dl class="divide-y divide-border-primary text-sm">
                        @foreach (['accreditation' => __('Accreditation not known'), 'expired' => __('Accreditation expired'), 'source' => __('No source'), 'verified' => __('Not verified in 12 months')] as $key => $label)
                            <div class="flex justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
                                <dt>{{ $label }}</dt>
                                <dd class="font-medium tabular-nums">{{ number_format($quality[$key]) }} <span class="font-normal text-text-muted">/ {{ number_format($catalogue['institutions']) }}</span></dd>
                            </div>
                        @endforeach
                    </dl>
                </x-ui.card>
            </div>
        @endif
    </x-ui.section>
</div>
