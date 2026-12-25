<x-slot:description>{{ __('Files of institutions, imported and reviewed together.') }}</x-slot>
<x-slot:actions><x-ui.button :href="route('admin.import')"><x-ui.icon name="upload" /> {{ __('Import a file') }}</x-ui.button></x-slot>

<div class="space-y-4">
    @if (! $batches || $batches->isEmpty())
        <x-ui.empty>{{ __('No files have been imported.') }}</x-ui.empty>
    @else
        <x-ui.table :caption="__('Imported files')">
            <x-slot:head>
                <tr>
                    <th scope="col">{{ __('Sent') }}</th>
                    <th scope="col">{{ __('Sender') }}</th>
                    <th scope="col">{{ __('Rows') }}</th>
                    <th scope="col">{{ __('Waiting') }}</th>
                    <th scope="col">{{ __('Approved') }}</th>
                    <th scope="col">{{ __('Rejected') }}</th>
                    <th scope="col">{{ __('Failed') }}</th>
                </tr>
            </x-slot:head>
            @foreach ($batches as $batch)
                <tr wire:key="{{ $batch->batch_id }}">
                    <td><a class="font-medium text-primary underline" href="{{ route('admin.batch', $batch->batch_id) }}">{{ \Illuminate\Support\Carbon::parse($batch->sent_at)->isoFormat('lll') }}</a></td>
                    <td class="break-all">{{ $batch->senderEmail() ?? '–' }}</td>
                    @foreach (['total', 'pending', 'approved', 'rejected', 'failed'] as $column)
                        <td class="tabular-nums">{{ $batch->$column }}</td>
                    @endforeach
                </tr>
            @endforeach
        </x-ui.table>
        {{ $batches->links() }}
    @endif
</div>
