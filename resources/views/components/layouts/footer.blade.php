<footer class="border-t border-border-primary bg-background-surface text-sm text-text-muted">
    <x-layouts.container class="flex flex-wrap items-center justify-between gap-x-8 gap-y-2 py-5">
        <p>{{ __('Open data on education in Africa, under') }} <a class="underline underline-offset-2 hover:text-text-primary" href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></p>
        <nav aria-label="{{ __('Footer') }}" class="flex flex-wrap gap-x-6 gap-y-2">
            <a class="hover:text-text-primary hover:underline" href="/docs">{{ __('Docs') }}</a>
            <a class="hover:text-text-primary hover:underline" href="{{ route('contribute.home') }}">{{ __('Contribute') }}</a>
            <a class="hover:text-text-primary hover:underline" href="{{ route('login') }}">{{ __('Moderator sign-in') }}</a>
            @if (\App\Support\Legal::ready())
                <a class="hover:text-text-primary hover:underline" href="{{ route('privacy') }}">{{ __('Privacy') }}</a>
                <a class="hover:text-text-primary hover:underline" href="{{ route('terms') }}">{{ __('Terms') }}</a>
            @endif
        </nav>
    </x-layouts.container>
</footer>
