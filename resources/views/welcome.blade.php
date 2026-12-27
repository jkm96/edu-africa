@php($api = url('/api/v1'))

<x-layouts.base :metaTitle="__('EduAfrika: an open API for education in Africa')" :metaDescription="__('Free, open data on universities, colleges, high schools and vocational schools across Africa, with programs, locations and contacts. No key needed.')">
    <x-slot:nav>
        <nav aria-label="{{ __('Main') }}" class="flex flex-1 gap-x-6 max-md:flex-col max-md:items-start">
            <x-layouts.nav-link href="/docs">{{ __('Docs') }}</x-layouts.nav-link>
            <x-layouts.nav-link :href="route('contribute.home')">{{ __('Contribute') }}</x-layouts.nav-link>
            <x-layouts.nav-link :href="route('contribute.track')">{{ __('Track') }}</x-layouts.nav-link>
        </nav>
        <x-layouts.nav-link :href="route('contribute.sign-in')">{{ __('Sign in') }}</x-layouts.nav-link>
    </x-slot:nav>

    <div class="grid items-center gap-10 pb-6 lg:grid-cols-2 lg:gap-12 lg:py-8">
        <div class="space-y-6">
            <h1 class="text-4xl font-semibold tracking-tight text-balance sm:text-5xl">{{ __('An open API for education in Africa') }}</h1>
            <p class="text-lg text-text-muted">{{ __('EduAfrika provides data on universities, colleges, high schools and vocational schools across Africa, with their programs, locations and contacts. Reading is free and needs no account or key.') }}</p>
            <div class="flex flex-wrap gap-3">
                <x-ui.button href="/docs">{{ __('Read the docs') }} <x-ui.icon name="arrow" class="rtl:rotate-180" /></x-ui.button>
                <x-ui.button variant="secondary" href="/docs.openapi">{{ __('OpenAPI file') }}</x-ui.button>
            </div>
            @if ($catalogue['institutions'])
                <dl class="flex flex-wrap gap-x-10 gap-y-4 border-t border-border-primary pt-6">
                    @foreach (['institutions' => __('Institutions'), 'programs' => __('Programs'), 'countries' => __('Countries')] as $key => $label)
                        <div class="flex flex-col-reverse">
                            <dt class="text-sm text-text-muted">{{ $label }}</dt>
                            <dd class="text-3xl font-semibold tracking-tight">{{ number_format($catalogue[$key]) }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>

        <x-ui.card :title="__('Try it')" class="min-w-0">
            <p class="mb-2 text-sm text-text-muted">{{ __('Universities in Kenya, with their programs:') }}</p>
            <pre class="overflow-x-auto rounded-lg bg-background-elevated p-3 text-xs leading-relaxed" tabindex="0" aria-label="{{ __('Example request') }}"><code>curl '{{ $api }}/institutions?country=KE&amp;type=university&amp;include=programs'</code></pre>
            <p class="mt-4 mb-2 text-sm text-text-muted">{{ __('The answer, shortened:') }}</p>
            <pre class="overflow-x-auto rounded-lg bg-background-elevated p-3 text-xs leading-relaxed" tabindex="0" aria-label="{{ __('Example answer') }}"><code>{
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
    </div>

    <x-ui.section :title="__('Main endpoints')" :description="__('Open one to see the answer in your browser.')">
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
                <td class="max-sm:w-1/2 max-sm:text-xs max-sm:break-words sm:whitespace-nowrap"><a class="font-mono text-primary underline" href="{{ $api }}/{{ $path }}">/{!! str_replace("/", "/<wbr>", e($path)) !!}</a></td>
                <td>{{ $description }}</td>
            </tr>
        @endforeach
    </x-ui.table>
    </x-ui.section>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card :title="__('Good to know')">
            <ul class="space-y-3 text-sm">
                @foreach ([
                    __('60 requests a minute without a token, 600 with one.'),
                    __('Use updated_since to fetch only what changed.'),
                ] as $fact)
                    <li class="flex gap-3"><x-ui.icon name="check" class="text-primary" /> {{ $fact }}</li>
                @endforeach
                <li class="flex gap-3"><x-ui.icon name="check" class="text-primary" /> <span class="min-w-0">{{ __('Base address:') }} <code class="break-all">{{ $api }}</code></span></li>
                <li class="flex gap-3"><x-ui.icon name="check" class="text-primary" /> <span>{{ __('Free to use with credit, under') }} <a class="text-primary underline underline-offset-2" href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>.</span></li>
            </ul>
        </x-ui.card>
        <section class="flex flex-col items-start justify-between gap-5 rounded-card bg-primary-soft p-5">
            <div class="space-y-2">
                <h2 class="text-lg font-semibold">{{ __('Something missing or wrong?') }}</h2>
                <p class="text-sm">{{ __('Anyone can add or correct an institution. A moderator checks it before it is published.') }}</p>
            </div>
            <x-ui.button variant="secondary" :href="route('contribute.home')">{{ __('Add or correct an institution') }}</x-ui.button>
        </section>
    </div>
</x-layouts.base>
