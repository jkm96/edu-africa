@props(['current'])

<nav aria-label="{{ __('Users') }}" class="flex gap-x-6 border-b border-border-primary">
    @foreach (['admin.team' => __('Team'), 'admin.contributors' => __('Contributors'), 'admin.senders' => __('Senders')] as $tab => $label)
        <x-layouts.nav-link :href="route($tab)" :active="$tab === $current">{{ $label }}</x-layouts.nav-link>
    @endforeach
</nav>
