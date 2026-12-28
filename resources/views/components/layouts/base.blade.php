{{-- `width` limits the content inside the shared container; the content always starts where the logo does. --}}
@props(['title' => null, 'description' => null, 'metaTitle' => null, 'metaDescription' => null, 'actions' => null, 'aside' => null, 'nav' => null, 'width' => null])

@php($staff = auth('admin')->check())

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="referrer" content="no-referrer">
        <x-layouts.meta :title="$metaTitle ?? ($title ? $title.' · EduAfrika' : 'EduAfrika')" :description="$metaDescription ?? $description" />
        @vite(['resources/css/app.css'])
        @livewireStyles
    </head>
    <body class="panel flex min-h-screen flex-col bg-background-base font-sans text-text-primary antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-background-surface focus:p-3">{{ __('Skip to content') }}</a>
        <header class="border-b border-border-primary bg-background-surface" @if ($nav) x-data="{ open: false }" x-on:keydown.escape="if (open) { open = false; $refs.toggle.focus() }" @endif>
            <x-layouts.container class="flex flex-wrap items-center gap-x-8 py-2">
                <x-layouts.logo :href="route($staff ? 'admin.dashboard' : 'home')" />
                @if ($nav)
                    <button type="button" x-ref="toggle" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-expanded="false" aria-controls="menu" class="ms-auto inline-flex min-h-10 cursor-pointer items-center gap-2 text-sm font-medium md:hidden">
                        <x-ui.icon name="menu" /> {{ __('Menu') }}
                    </button>
                    <div id="menu" class="max-md:hidden flex flex-1 items-center gap-x-6 max-md:basis-full max-md:flex-col max-md:items-start max-md:pb-2" x-bind:class="{ 'max-md:hidden': ! open }">
                        {{ $nav }}
                    </div>
                @endif
            </x-layouts.container>
        </header>
        <main id="main" class="flex-1 py-8 sm:py-10">
            <x-layouts.container class="space-y-6">
                @if ($title)
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div class="max-w-3xl space-y-1">
                            <h1 class="text-2xl font-semibold tracking-tight text-balance break-words sm:text-3xl">{{ $title }}</h1>
                            @if ($description)
                                <p class="text-text-muted">{{ $description }}</p>
                            @endif
                        </div>
                        @if ($actions)
                            <div class="flex flex-wrap gap-3">{{ $actions }}</div>
                        @endif
                    </div>
                @endif
                @if ($aside)
                    <div class="flex flex-col gap-x-12 gap-y-8 lg:flex-row lg:items-start">
                        <div class="{{ $width }} w-full min-w-0 space-y-6">{{ $slot }}</div>
                        <aside class="w-full max-w-sm text-sm text-text-muted lg:min-w-64 lg:flex-1">{{ $aside }}</aside>
                    </div>
                @else
                    <div class="{{ $width }} space-y-6">{{ $slot }}</div>
                @endif
            </x-layouts.container>
        </main>
        @unless ($staff)
            <x-layouts.footer />
        @endunless
        <x-ui.toasts />
        @livewireScripts
    </body>
</html>
