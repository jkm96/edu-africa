@php($area = $isAdmin ? 'admin' : 'contribute')

<x-dynamic-component :component="'layouts.'.$area" :title="__('Import institutions')">
    <x-ui.card>
        <form method="post" action="{{ route($area.'.import') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <p class="text-sm">
                {{ __('Send up to :max new institutions in one CSV file. The first row names the columns.', ['max' => \App\Services\Submission\SubmissionIntake::MAX_IMPORT_ROWS]) }}
                <a class="text-primary underline" href="{{ route($area.'.import.template') }}">{{ __('Download a template') }}</a>
            </p>
            @if ($isAdmin)
                <p class="text-sm">{{ __('Your rows are published without review, except those that the checks flag.') }}</p>
            @endif
            <x-ui.field type="file" name="file" accept=".csv,text/csv" :label="__('CSV file')" required />
            @if (count($errors->get('file')) > 1)
                <ul class="max-h-60 list-disc overflow-y-auto ps-5 text-sm text-text-danger">
                    @foreach ($errors->get('file') as $message)<li>{{ $message }}</li>@endforeach
                </ul>
            @endif
            <x-contribute.licence name="accept_licence" value="1" />
            <x-ui.button type="submit">{{ __('Import') }}</x-ui.button>
        </form>
    </x-ui.card>

    @if (session('rejected'))
        <x-ui.card :title="__('Rows that were not accepted')">
            <ul class="max-h-80 space-y-1 overflow-y-auto text-sm">
                @foreach (session('rejected') as $row)
                    <li>{{ __('Line :line', ['line' => $row['line']]) }}: {{ $row['message'] }}</li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    @if ($batches && $batches->isNotEmpty())
        <x-ui.table :caption="__('Imported files')">
            <x-slot:head><tr><th scope="col">{{ __('Sent') }}</th><th scope="col">{{ __('Rows') }}</th><th scope="col">{{ __('Waiting') }}</th><th scope="col">{{ __('Approved') }}</th><th scope="col">{{ __('Rejected') }}</th></tr></x-slot:head>
            @foreach ($batches as $batch)
                <tr>
                    <td><a class="text-primary underline" href="{{ $isAdmin ? route('admin.batch', $batch->batch_id) : route('contribute.mine', ['batch' => $batch->batch_id]) }}">{{ \Illuminate\Support\Carbon::parse($batch->sent_at)->isoFormat('lll') }}</a></td>
                    @foreach (['total', 'pending', 'approved', 'rejected'] as $column)<td class="tabular-nums">{{ $batch->$column }}</td>@endforeach
                </tr>
            @endforeach
        </x-ui.table>
        {{ $batches->links() }}
    @endif
</x-dynamic-component>
