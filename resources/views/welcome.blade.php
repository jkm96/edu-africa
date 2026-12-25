@php
    $api = url('/api/v1');
    $isStaff = (bool) auth()->user()?->isStaff();
@endphp

<x-layouts.base width="max-w-4xl">
    <x-slot:nav>
        <nav aria-label="{{ __('Main') }}" class="flex flex-1 flex-wrap gap-x-5">
            <x-layouts.nav-link href="/docs">{{ __('Docs') }}</x-layouts.nav-link>
            @if ($isStaff)
                <x-layouts.nav-link :href="route('admin.dashboard')">{{ __('Admin panel') }}</x-layouts.nav-link>
            @else
                <x-layouts.nav-link :href="route('contribute.home')">{{ __('Contribute') }}</x-layouts.nav-link>
            @endif
        </nav>
    </x-slot:nav>

    <div class="space-y-4 py-4">
        <h1 class="text-3xl font-semibold text-balance">{{ __('An open API for education in Africa') }}</h1>
        <p class="max-w-2xl text-lg text-text-muted">{{ __('EduAfrika provides data on universities, colleges, high schools and vocational schools across Africa, with their programs, locations and contacts. Reading is free and needs no account or key.') }}</p>
        <div class="flex flex-wrap gap-3">
            <x-ui.button href="/docs">{{ __('Read the docs') }}</x-ui.button>
            <x-ui.button variant="secondary" href="/docs.openapi">{{ __('OpenAPI file') }}</x-ui.button>
        </div>
    </div>

    <x-ui.card :title="__('Try it')">
        <p class="mb-2 text-sm">{{ __('Universities in Kenya, with their programs:') }}</p>
        <pre class="overflow-x-auto rounded-md bg-background-elevated p-3 text-sm" tabindex="0" aria-label="{{ __('Example request') }}"><code>curl '{{ $api }}/institutions?country=KE&amp;type=university&amp;include=programs'</code></pre>
        <p class="mt-4 mb-2 text-sm">{{ __('The answer, shortened:') }}</p>
        <pre class="overflow-x-auto rounded-md bg-background-elevated p-3 text-sm" tabindex="0" aria-label="{{ __('Example answer') }}"><code>{
  "success": true,
  "data": [
    {
      "name": "Sample University of Nairobi (fictional)",
      "type": "university",
      "ownership_type": "public",
      "accreditation_status": "unknown",
      "location": { "country": "KE", "country_name": "Kenya", "city": "Nairobi" },
      "programs": [{ "name": "BSc Computer Science", "level": "degree" }]
    }
  ],
  "meta": { "pagination": { "current_page": 1, "total_count": 1 } }
}</code></pre>
    </x-ui.card>

    <x-ui.table :caption="__('Main endpoints')">
        <x-slot:head><tr><th scope="col">{{ __('Address') }}</th><th scope="col">{{ __('What you get') }}</th></tr></x-slot:head>
        @foreach ([
            'institutions' => __('Institutions, filtered by country, region, city, type, ownership, accreditation or tag'),
            'programs' => __('Programs, filtered by level, mode or institution'),
            'locations' => __('Places that have institutions'),
            'tags' => __('Topics, such as STEM'),
            'countries' => __('Country codes to use in filters'),
            'exports/institutions.csv' => __('All institutions in one file, rebuilt every night. Also as JSON, and for programs'),
        ] as $path => $description)
            <tr>
                <td class="whitespace-nowrap"><a class="font-mono text-primary underline" href="{{ $api }}/{{ $path }}">/{{ $path }}</a></td>
                <td>{{ $description }}</td>
            </tr>
        @endforeach
    </x-ui.table>

    <x-ui.card :title="__('Good to know')">
        <ul class="list-disc space-y-1 ps-5 text-sm">
            <li>{{ __('Base address:') }} <code class="break-all">{{ $api }}</code></li>
            <li>{{ __('60 requests a minute without a token, 600 with one.') }}</li>
            <li>{{ __('Use updated_since to fetch only what changed.') }}</li>
            <li>{{ __('Free to use with credit, under') }} <a class="text-primary underline" href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>.</li>
        </ul>
    </x-ui.card>

    <x-ui.card :title="__('Something missing or wrong?')">
        <p class="mb-3 text-sm">{{ __('Anyone can add or correct an institution. A moderator checks it before it is published.') }}</p>
        <x-ui.button variant="secondary" :href="$isStaff ? route('admin.institutions') : route('contribute.home')">{{ __('Add or correct an institution') }}</x-ui.button>
    </x-ui.card>

    @unless ($isStaff)
    <footer class="text-sm text-text-muted"><a class="underline" href="{{ route('login') }}">{{ __('Moderator sign-in') }}</a></footer>
    @endunless
</x-layouts.base>
