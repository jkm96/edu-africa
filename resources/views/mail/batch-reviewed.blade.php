{{ __('Your import was reviewed. This is where it stands now:') }}

@foreach ($counts as $status => $count)
{{ __("panel.status.$status") }}: {{ $count }}
@endforeach

{!! $url !!}
