@props(['code', 'title'])

{{-- Separate from the base layout, which reads the signed-in user: this page must also work without the database. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="referrer" content="no-referrer">
        <meta name="robots" content="noindex">
        <title>{{ $title }} · EduAfrika</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="panel flex min-h-screen flex-col bg-background-base font-sans text-text-primary antialiased">
        <header class="border-b border-border-primary bg-background-surface">
            <div class="mx-auto flex max-w-6xl px-4 py-2">
                <a href="{{ route('home') }}" class="py-2 font-semibold">EduAfrika</a>
            </div>
        </header>
        <main class="mx-auto flex w-full max-w-xl flex-1 flex-col items-center justify-center gap-4 px-4 py-12 text-center">
            <p class="text-sm font-medium text-text-muted">{{ __('Error :code', ['code' => $code]) }}</p>
            <h1 class="text-3xl font-semibold text-balance">{{ $title }}</h1>
            <div class="text-text-muted">{{ $slot }}</div>
            <div class="mt-2 flex flex-wrap justify-center gap-3">
                {{ $actions ?? '' }}
                <x-ui.button :variant="isset($actions) ? 'secondary' : 'primary'" :href="route('home')">{{ __('Go to the homepage') }}</x-ui.button>
            </div>
        </main>
    </body>
</html>
