@props(['title' => null])

<x-layouts.base :title="$title" width="max-w-3xl" :home="route('contribute.home')">
    <x-slot:nav>
        <nav aria-label="{{ __('Main') }}" class="flex flex-1 flex-wrap gap-x-5">
            <x-layouts.nav-link :href="route('contribute.home')" :active="request()->routeIs('contribute.home', 'contribute.create', 'contribute.correct')">{{ __('Contribute') }}</x-layouts.nav-link>
            <x-layouts.nav-link :href="route('contribute.track')" :active="request()->routeIs('contribute.track')">{{ __('Track') }}</x-layouts.nav-link>
            @auth
                <x-layouts.nav-link :href="route('contribute.mine')" :active="request()->routeIs('contribute.mine')">{{ __('My submissions') }}</x-layouts.nav-link>
            @endauth
            @can('import')
                <x-layouts.nav-link :href="route('contribute.import')" :active="request()->routeIs('contribute.import')">{{ __('Import') }}</x-layouts.nav-link>
            @endcan
        </nav>
        @auth
            <form method="post" action="{{ route('contribute.sign-out') }}">
                @csrf
                <button class="cursor-pointer py-2 text-sm text-text-muted hover:text-text-primary">{{ __('Sign out') }}</button>
            </form>
        @else
            <x-layouts.nav-link :href="route('contribute.sign-in')" :active="request()->routeIs('contribute.sign-in')">{{ __('Sign in') }}</x-layouts.nav-link>
        @endauth
    </x-slot:nav>
    {{ $slot }}
</x-layouts.base>
