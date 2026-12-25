@props(['title' => null, 'description' => null, 'actions' => null])

<x-layouts.base :title="$title" :description="$description" :actions="$actions">
    <x-slot:nav>
        <nav aria-label="{{ __('Main') }}" class="flex flex-1 gap-x-6 max-md:flex-col max-md:items-start">
            <x-layouts.nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">{{ __('Overview') }}</x-layouts.nav-link>
            <x-layouts.nav-link :href="route('admin.queue')" :active="request()->routeIs('admin.queue', 'admin.submission')">{{ __('Review') }}</x-layouts.nav-link>
            <x-layouts.nav-link :href="route('admin.batches')" :active="request()->routeIs('admin.batches', 'admin.batch', 'admin.import')">{{ __('Batches') }}</x-layouts.nav-link>
            <x-layouts.nav-link :href="route('admin.institutions')" :active="request()->routeIs('admin.institutions', 'admin.institution', 'admin.institution.create')">{{ __('Institutions') }}</x-layouts.nav-link>
            <x-layouts.nav-link :href="route('admin.tags')" :active="request()->routeIs('admin.tags')">{{ __('Tags') }}</x-layouts.nav-link>
            @can('manage-users')
                <x-layouts.nav-link :href="route('admin.team')" :active="request()->routeIs('admin.team', 'admin.contributors', 'admin.senders')">{{ __('Users') }}</x-layouts.nav-link>
            @endcan
        </nav>
        <x-layouts.nav-link :href="route('admin.profile')" :active="request()->routeIs('admin.profile')">{{ __('Profile') }}</x-layouts.nav-link>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="cursor-pointer py-2 text-sm text-text-muted hover:text-text-primary">{{ __('Sign out') }}</button>
        </form>
    </x-slot:nav>
    {{ $slot }}
</x-layouts.base>
