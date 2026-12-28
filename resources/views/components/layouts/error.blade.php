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
        <x-layouts.icons />
        @vite(['resources/css/app.css'])
    </head>
    <body class="panel flex min-h-screen flex-col bg-background-base font-sans text-text-primary antialiased">
        <header class="border-b border-border-primary bg-background-surface">
            <x-layouts.container class="flex py-2"><x-layouts.logo :href="route('home')" /></x-layouts.container>
        </header>
        <main class="flex flex-1 items-center py-12">
            <x-layouts.container>
                <div class="max-w-xl space-y-4">
                    <p class="inline-flex rounded-full bg-primary-soft px-3 py-1 text-sm font-medium text-primary">{{ __('Error :code', ['code' => $code]) }}</p>
                    <h1 class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ $title }}</h1>
                    <div class="text-lg text-text-muted">{{ $slot }}</div>
                    <div class="flex flex-wrap gap-3 pt-2">
                        {{ $actions ?? '' }}
                        <x-ui.button :variant="isset($actions) ? 'secondary' : 'primary'" :href="route('home')">{{ __('Go to the homepage') }}</x-ui.button>
                    </div>
                </div>
            </x-layouts.container>
        </main>
    </body>
</html>
