@php
    use Knuckles\Scribe\Tools\WritingUtils as u;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
{{-- Based on Scribe's default theme. Changed: files come from our own address, and the page has our meta tags and a main landmark. --}}
{{-- Verbatim parts stay Blade code in resources/views/scribe/index.blade.php, and run when the page is opened. --}}
@verbatim
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-layouts.meta title="API documentation · EduAfrika" description="How to use the EduAfrika API: endpoints, filters, limits and examples for open data on universities, colleges and schools in Africa." />

@endverbatim

    <link rel="stylesheet" href="{!! $assetPathPrefix !!}css/theme-default.style.css" media="screen">
    <link rel="stylesheet" href="{!! $assetPathPrefix !!}css/theme-default.print.css" media="print">

@verbatim
    <link rel="stylesheet" href="{{ asset('vendor/docs/obsidian.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/docs/docs.css') }}">
    <script defer src="{{ asset('vendor/docs/lodash.min.js') }}"></script>
    <script defer src="{{ asset('vendor/docs/highlight.min.js') }}"></script>
    <script defer src="{{ asset('vendor/docs/jets.min.js') }}"></script>
@endverbatim

@if(isset($metadata['example_languages']))
    <style id="language-style">
        /* starts out as display none and is replaced with js later  */
        @foreach($metadata['example_languages'] as $lang)
            body .content .{{ $lang }}-example code { display: none; }
        @endforeach
    </style>
@endif

@if($tryItOut['enabled'] ?? true)
    <script>
        var tryItOutBaseUrl = "{!! $tryItOut['base_url'] ?? $baseUrl !!}";
        var useCsrf = Boolean({!! $tryItOut['use_csrf'] ?? null !!});
        var csrfUrl = "{!! $tryItOut['csrf_url'] ?? null !!}";
    </script>
    <script defer src="{{ u::getVersionedAsset($assetPathPrefix.'js/tryitout.js') }}"></script>
@endif

    <script defer src="{{ u::getVersionedAsset($assetPathPrefix.'js/theme-default.js') }}"></script>

</head>

<body data-languages="{{ json_encode($metadata['example_languages'] ?? []) }}">

@include("scribe::themes.default.sidebar")

<div class="page-wrapper">
    <div class="dark-box"></div>
    <main class="content">
        {!! $intro !!}

        {!! $auth !!}

        @include("scribe::themes.default.groups")

        {!! $append !!}
    </main>
    <div class="dark-box">
        @if(isset($metadata['example_languages']))
            <div class="lang-selector">
                @foreach($metadata['example_languages'] as $name => $lang)
                    @php if (is_numeric($name)) $name = $lang; @endphp
                    <button type="button" class="lang-button" data-language-name="{{$lang}}">{{$name}}</button>
                @endforeach
            </div>
        @endif
    </div>
</div>
</body>
</html>
