{{-- The legal texts are in English only, on purpose: a translation has legal weight and needs its own review. --}}
@props(['title'])

<section lang="en" dir="ltr" class="space-y-3 [&_li]:mt-1.5 [&_ul]:list-disc [&_ul]:ps-5">
    <h2 class="text-lg font-semibold tracking-tight">{{ $title }}</h2>
    {{ $slot }}
</section>
