@props(['title' => null, 'description' => null, 'actions' => null])

<x-layouts.base :title="$title" :description="$description" :actions="$actions" width="max-w-3xl">
    <x-slot:nav>
        <nav aria-label="{{ __('Main') }}" class="flex flex-1 gap-x-6 max-md:flex-col max-md:items-start">
            <x-layouts.nav-link :href="route('contribute.home')" :active="request()->routeIs('contribute.home', 'contribute.create', 'contribute.correct')">{{ __('Contribute') }}</x-layouts.nav-link>
            <x-layouts.nav-link :href="route('contribute.track')" :active="request()->routeIs('contribute.track')">{{ __('Track') }}</x-layouts.nav-link>
            @auth
                <x-layouts.nav-link :href="route('contribute.mine')" :active="request()->routeIs('contribute.mine')">{{ __('My submissions') }}</x-layouts.nav-link>
            @endauth
            @can('import')
                <x-layouts.nav-link :href="route('contribute.import')" :active="request()->routeIs('contribute.import')">{{ __('Import') }}</x-layouts.nav-link>
            @endcan
            <x-layouts.nav-link href="/docs">{{ __('Docs') }}</x-layouts.nav-link>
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
    <x-slot:aside>
        <h2 class="font-semibold text-text-primary">{{ __('How it works') }}</h2>
        <ol class="mt-4 space-y-4">
            @foreach ([
                __('Send it') => __('Search first, then add or correct an institution. A page that confirms the data speeds up the review.'),
                __('Confirm your email') => __('Without an account, open the link we email you. It works for 48 hours.'),
                __('A moderator checks it') => __('It is published only after approval. Use your reference to follow it.'),
            ] as $heading => $text)
                <li class="flex gap-3">
                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary-soft text-xs font-semibold text-primary" aria-hidden="true">{{ $loop->iteration }}</span>
                    <span><strong class="block font-medium text-text-primary">{{ $heading }}</strong>{{ $text }}</span>
                </li>
            @endforeach
        </ol>
    </x-slot:aside>
    {{ $slot }}
</x-layouts.base>
