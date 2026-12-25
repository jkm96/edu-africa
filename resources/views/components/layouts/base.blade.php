@props(['title' => null, 'nav' => null, 'width' => 'max-w-6xl'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="referrer" content="no-referrer">
        <title>{{ $title ? "$title · " : '' }}EduAfrika</title>
        @vite(['resources/css/app.css'])
        @livewireStyles
    </head>
    <body class="panel min-h-screen bg-background-base font-sans text-text-primary antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-background-surface focus:p-3">{{ __('Skip to content') }}</a>
        <header class="border-b border-border-primary bg-background-surface">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-1 px-4 py-2">
                <a href="{{ route(auth('admin')->check() ? 'admin.dashboard' : 'home') }}" class="py-2 font-semibold">EduAfrika</a>
                {{ $nav }}
            </div>
        </header>
        <main id="main" class="mx-auto {{ $width }} space-y-6 px-4 py-6">
            @if ($title)
                <h1 class="text-2xl font-semibold">{{ $title }}</h1>
            @endif
            {{ $slot }}
        </main>
        <x-ui.toasts />
        @livewireScripts
    </body>
</html>
