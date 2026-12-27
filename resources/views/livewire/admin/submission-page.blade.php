@use('App\Utils\{Countries, Labels}')

<x-slot:actions><x-ui.button variant="secondary" :href="route('admin.queue')">{{ __('Back to review') }}</x-ui.button></x-slot>

<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-3 text-sm">
        <x-ui.status :status="$submission->status" />
        <span>{{ __("panel.kind.{$submission->kind->value}") }}</span>
        <span>{{ __('Sent :time by :sender', ['time' => $submission->created_at->diffForHumans(), 'sender' => $submission->senderEmail() ?? __('unknown')]) }}</span>
        @if ($submission->batch_id)
            <a class="text-primary underline" href="{{ route('admin.batch', $submission->batch_id) }}">{{ __('Batch') }}</a>
        @endif
        @if ($submission->institution && ! $submission->institution->trashed())
            <a class="text-primary underline" href="{{ route('admin.institution', $submission->institution) }}">{{ __('Open institution') }}</a>
        @endif
    </div>

    @if ($submission->status->value === 'unverified')
        <x-ui.notice>{{ __('The sender has not confirmed their email address yet. You can review this once they do.') }}</x-ui.notice>
    @endif
    @if ($submission->last_error)
        <x-ui.notice tone="danger">{{ __('The last attempt failed:') }} {{ $submission->last_error }}</x-ui.notice>
    @endif
    @if ($submission->rejection_reason)
        <x-ui.notice tone="neutral">{{ __('Reason:') }} {{ $submission->rejection_reason }}</x-ui.notice>
    @endif
    @if ($submission->reviewed_at)
        <p class="text-sm text-text-muted">{{ __('Reviewed :time by :reviewer', ['time' => $submission->reviewed_at->diffForHumans(), 'reviewer' => $submission->reviewer->name ?? __('the automatic checks')]) }}</p>
    @endif

    @if ($waiting && $submission->flags)
        <x-ui.card :title="__('Look at this first')">
            <ul class="space-y-2 text-sm">
                @foreach ($submission->flags as $flag)
                    <li><x-ui.badge tone="warning">{{ __("panel.flag.$flag") }}</x-ui.badge> {{ __("panel.flag_help.$flag") }}</li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    @if (count($matches) || count($queued))
        <x-ui.card :title="__('Possible duplicates')">
            <ul class="space-y-2 text-sm">
                @foreach ($matches as $match)
                    <li>
                        @if ($match->trashed())
                            {{ $match->name }} <x-ui.badge>{{ __('Deleted') }}</x-ui.badge>
                        @else
                            <a class="text-primary underline" href="{{ route('admin.institution', $match) }}">{{ $match->name }}</a>
                            @unless ($match->isActive())<x-ui.badge tone="warning">{{ __('Deactivated') }}</x-ui.badge>@endunless
                        @endif
                        {{ collect([$match->location->city, Countries::name($match->location->country)])->filter()->join(', ') }}
                    </li>
                @endforeach
                @foreach ($queued as $other)
                    <li><a class="text-primary underline" href="{{ route('admin.submission', $other) }}">{{ $other->payload['name'] }}</a> <x-ui.badge tone="warning">{{ __('Also waiting') }}</x-ui.badge></li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    @if ($correcting)
        <x-ui.card :title="__('Correct before approving')">
            <form wire:submit="saveCorrection" class="space-y-6">
                <x-institution.details />
                <x-institution.location />
                @if (! $isUpdate)
                    <x-institution.programs :programs="$form->data['programs']" />
                @endif
                <x-ui.field type="url" wire:model="form.source_url" :label="Labels::field('source_url')" />
                @error('form.data')<x-ui.notice tone="danger">{{ $message }}</x-ui.notice>@enderror
                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="submit">{{ __('Save correction') }}</x-ui.button>
                    <x-ui.button variant="secondary" wire:click="$set('correcting', false)">{{ __('Cancel') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @else
        <x-ui.table :caption="__('Submitted values')">
            <x-slot:head>
                <tr>
                    <th scope="col">{{ __('Field') }}</th>
                    @if ($isUpdate)<th scope="col">{{ $waiting ? __('Now') : __('Before') }}</th>@endif
                    <th scope="col">{{ $isUpdate ? __('Proposed') : __('Value') }}</th>
                </tr>
            </x-slot:head>
            @foreach ($rows as $row)
                <tr>
                    <th scope="row" class="font-medium">{{ Labels::field($row['field']) }}</th>
                    @if ($isUpdate)<td class="break-words">{{ Labels::value($row['field'], $row['old']) }}</td>@endif
                    <td @class(['break-words', 'bg-background-success font-semibold text-text-success' => $isUpdate && (string) $row['old'] !== (string) $row['new']])>{{ Labels::value($row['field'], $row['new']) }}</td>
                </tr>
            @endforeach
            <tr>
                <th scope="row" class="font-medium">{{ Labels::field('source_url') }}</th>
                @if ($isUpdate)<td>–</td>@endif
                <td class="break-all">
                    @if (preg_match('~^https?://~i', (string) $submission->source_url))
                        <a class="text-primary underline" href="{{ $submission->source_url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $submission->source_url }}</a>
                    @else
                        –
                    @endif
                </td>
            </tr>
        </x-ui.table>

        @if ($submission->payload['programs'] ?? [])
            <x-ui.table :caption="__('Programs')">
                <x-slot:head>
                    <tr>
                        @foreach (['name', 'level', 'mode', 'duration', 'faculty_or_school', 'tuition_fee', 'currency', 'language_of_instruction', 'entry_requirements'] as $field)
                            <th scope="col">{{ Labels::field($field) }}</th>
                        @endforeach
                    </tr>
                </x-slot:head>
                @foreach ($submission->payload['programs'] as $program)
                    <tr>
                        @foreach (['name', 'level', 'mode', 'duration', 'faculty_or_school', 'tuition_fee', 'currency', 'language_of_instruction', 'entry_requirements'] as $field)
                            <td>{{ Labels::value($field, $program[$field] ?? null) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </x-ui.table>
        @endif

        @if ($submission->original_payload)
            <details class="text-sm">
                <summary class="cursor-pointer py-2 text-primary">{{ __('Corrected by a moderator. Show what was sent') }}</summary>
                <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                    @foreach (\Illuminate\Support\Arr::dot($submission->original_payload) as $field => $value)
                        <dt class="text-text-muted">{{ Labels::field($field) }}</dt>
                        <dd class="break-words">{{ Labels::value($field, $value) }}</dd>
                    @endforeach
                </dl>
            </details>
        @endif

        @if ($waiting)
            <div class="sticky bottom-2 z-10 flex flex-wrap gap-3 rounded-card border border-border-primary bg-background-surface p-4 shadow-lg">
                <x-ui.button wire:click="approve">{{ __('Approve') }}</x-ui.button>
                <x-ui.button variant="danger" wire:click="$set('rejecting', true)">{{ __('Reject') }}</x-ui.button>
                <x-ui.button variant="secondary" wire:click="edit">{{ __('Correct first') }}</x-ui.button>
            </div>
        @elseif ($submission->status->value === 'approved')
            <x-ui.button variant="danger" wire:click="ask('undo')">{{ __('Undo approval') }}</x-ui.button>
        @endif
    @endif

    <x-ui.modal wire:model="rejecting" :title="__('Reject')">
        <form wire:submit="reject" class="space-y-4">
            <x-ui.field type="textarea" wire:model="reason" :label="__('Reason')" :hint="__('The submitter will see this.')" maxlength="500" required />
            <x-ui.button type="submit" variant="danger">{{ __('Reject') }}</x-ui.button>
        </form>
    </x-ui.modal>

    <x-ui.confirm :question="$this->question" />
</div>
