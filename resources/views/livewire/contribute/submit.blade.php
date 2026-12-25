@use('App\Utils\Labels')

{{-- After a step change, focus moves to the new heading so that keyboard and screen reader users follow. --}}
<div class="space-y-6" x-data x-on:step-changed.window="$nextTick(() => setTimeout(() => $refs.heading?.focus(), 50))">
    @if ($reference)
        <h2 x-ref="heading" tabindex="-1" class="text-lg font-semibold">{{ __('Thank you') }}</h2>
        <x-ui.notice tone="success">{{ $message }}</x-ui.notice>
        <x-ui.card>
            <p class="text-sm text-text-muted">{{ __('Your reference:') }}</p>
            <code class="mt-1 block text-lg font-semibold break-all select-all">{{ $reference }}</code>
            <p class="mt-2 text-sm text-text-muted">{{ __('Keep it to follow the review.') }}</p>
        </x-ui.card>
        <div class="flex flex-wrap gap-3">
            <x-ui.button :href="route('contribute.track', ['reference' => $reference])">{{ __('Track it') }}</x-ui.button>
            <x-ui.button variant="secondary" :href="route('contribute.home')">{{ __('Send another') }}</x-ui.button>
        </div>
    @else
        @php($all = $institution !== null)
        @php($last = $all || $step === \App\Livewire\Contribute\Submit::STEPS)

        @if ($all)
            <p class="text-sm">{{ __('Change only what is wrong. Only your changes are sent.') }}</p>
        @else
            @php($names = [1 => __('Institution'), 2 => __('Location'), 3 => __('Programs (optional)'), 4 => __('Source and licence')])
            <div class="flex gap-2" aria-hidden="true">
                @foreach ($names as $number => $name)
                    <span @class(['h-1.5 flex-1 rounded-full', $number <= $step ? 'bg-primary' : 'bg-background-elevated'])></span>
                @endforeach
            </div>
            <h2 x-ref="heading" tabindex="-1" class="text-lg font-semibold">
                {{ __('Step :step of :steps', ['step' => $step, 'steps' => \App\Livewire\Contribute\Submit::STEPS]) }}:
                {{ $names[$step] }}
            </h2>
        @endif

        <form wire:submit="{{ $last ? 'send' : 'next' }}" class="space-y-6">
            @if ($all || $step === 1)
                <x-ui.card wire:key="details" :title="$all ? __('Institution') : null"><x-institution.details /></x-ui.card>
            @endif
            @if ($all || $step === 2)
                <x-ui.card wire:key="location" :title="$all ? __('Location') : null"><x-institution.location /></x-ui.card>
            @endif
            @if (! $all && $step === 3)
                <x-institution.programs wire:key="programs" :programs="$form->data['programs']" />
            @endif
            @if ($last)
                <x-ui.card wire:key="source" class="space-y-4" :title="$all ? __('Source and licence') : null">
                    <div class="space-y-4">
                        <x-ui.field type="url" wire:model="form.source_url" :label="__('Page that confirms this')" placeholder="https://" :hint="__('Submissions with a source are reviewed first.')" />
                        @guest
                            <x-ui.field type="email" wire:model="email" :label="__('Your email')" :hint="__('We send a link to confirm the submission. It is not published.')" autocomplete="email" required />
                        @endguest
                        <x-contribute.licence wire:model="accepted" />
                        <div class="sr-only" aria-hidden="true">
                            <label>{{ __('Leave this empty') }} <input type="text" wire:model="nickname" tabindex="-1" autocomplete="off"></label>
                        </div>
                        @error('nickname')<x-ui.notice tone="danger">{{ $message }}</x-ui.notice>@enderror
                    </div>
                </x-ui.card>
            @endif

            @error('form.data')<x-ui.notice tone="danger">{{ $message }}</x-ui.notice>@enderror
            @if ($errors->any())
                <p class="text-sm text-text-danger" role="alert">{{ __('Some fields need your attention.') }}</p>
            @endif

            <div class="flex flex-wrap gap-3">
                @if (! $all && $step > 1)
                    <x-ui.button variant="secondary" wire:click="back">{{ __('Back') }}</x-ui.button>
                @endif
                <x-ui.button type="submit" wire:loading.attr="disabled">{{ $last ? __('Send') : __('Next') }}</x-ui.button>
            </div>
        </form>
    @endif
</div>
