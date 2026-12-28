{{-- For search engines and for previews of shared links. Only the pages in App\Support\Seo are meant to be found. --}}
@props(['title', 'description' => null])

@php($canonical = \App\Support\Seo::canonical())
@php($description = trim(html_entity_decode(strip_tags((string) $description), ENT_QUOTES)))

<title>{{ $title }}</title>
@if ($canonical)
    @if ($description)
        <meta name="description" content="{{ $description }}">
        <meta property="og:description" content="{{ $description }}">
    @endif
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="EduAfrika">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ \App\Support\Seo::url('images/social.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ __('EduAfrika: an open API for education in Africa') }}">
    <meta name="twitter:card" content="summary_large_image">
@else
    <meta name="robots" content="noindex">
@endif
<x-layouts.icons />
