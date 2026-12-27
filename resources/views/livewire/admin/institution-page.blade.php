@use('App\Utils\Labels')
@use('App\Utils\Enums\ContactType')

<div class="space-y-6">
    @unless ($institution->isActive())
        <x-ui.notice tone="warning">
            <p class="font-medium">{{ __('Deactivated :time. The public cannot see this institution or its programs.', ['time' => $institution->deactivated_at->diffForHumans()]) }}</p>
            <p>{{ __('Reason:') }} {{ $institution->deactivation_reason }}</p>
        </x-ui.notice>
    @endunless

    <x-ui.card :title="__('Details')">
        <form wire:submit="save" class="space-y-6">
            <x-institution.details />
            <x-institution.location />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field type="url" wire:model="form.source_url" :label="Labels::field('source_url')" />
                <x-ui.field type="date" wire:model="verifiedOn" :label="Labels::field('last_verified_on')" />
            </div>
            @error('form.data')<x-ui.notice tone="danger">{{ $message }}</x-ui.notice>@enderror
            <x-ui.button type="submit">{{ __('Save') }}</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card :title="__('Programs')">
        <ul class="mb-4 divide-y divide-border-primary text-sm">
            @foreach ($programs as $item)
                <li wire:key="program-{{ $item->id }}" class="flex flex-wrap items-center gap-x-4 py-1">
                    <span class="flex-1">{{ $item->name }}, {{ Labels::value('level', $item->level) }}</span>
                    <x-ui.button variant="link" wire:click="editProgram({{ $item->id }})" aria-label="{{ __('Edit :name', ['name' => $item->name]) }}">{{ __('Edit') }}</x-ui.button>
                    @can('delete')
                        <x-ui.button variant="link" wire:click="ask('deleteProgram', { id: {{ $item->id }} })" aria-label="{{ __('Delete :name', ['name' => $item->name]) }}">{{ __('Delete') }}</x-ui.button>
                    @endcan
                </li>
            @endforeach
        </ul>
        <x-ui.button variant="secondary" wire:click="editProgram">{{ __('Add a program') }}</x-ui.button>
    </x-ui.card>

    <x-ui.card :title="__('Contacts')">
        <ul class="mb-4 divide-y divide-border-primary text-sm">
            @foreach ($contacts as $item)
                <li wire:key="contact-{{ $item->id }}" class="flex flex-wrap items-center gap-x-4 py-1">
                    <span class="flex-1 break-all">{{ $item->label }}: {{ $item->value }} ({{ Labels::options('contact_type', ContactType::class)[$item->type->value] }})</span>
                    <x-ui.button variant="link" wire:click="ask('deleteContact', { id: {{ $item->id }} })" aria-label="{{ __('Delete :name', ['name' => $item->label]) }}">{{ __('Delete') }}</x-ui.button>
                </li>
            @endforeach
        </ul>
        <form wire:submit="addContact" class="grid items-end gap-4 sm:grid-cols-4">
            <x-ui.field type="select" wire:model="contact.type" :label="__('Type')" :options="Labels::options('contact_type', ContactType::class)" />
            <x-ui.field wire:model="contact.label" :label="__('Label')" />
            <x-ui.field wire:model="contact.value" :label="__('Value')" />
            <x-ui.button type="submit" variant="secondary">{{ __('Add contact') }}</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card :title="__('Tags')">
        @if ($allTags && count($allTags))
            <form wire:submit="saveTags">
                <div class="mb-4 grid gap-x-4 sm:grid-cols-3">
                    @foreach ($allTags as $tag)
                        <x-ui.checkbox wire:key="tag-{{ $tag->id }}" wire:model="tags" value="{{ $tag->slug }}">{{ $tag->name }}</x-ui.checkbox>
                    @endforeach
                </div>
                <x-ui.button type="submit" variant="secondary">{{ __('Save tags') }}</x-ui.button>
            </form>
        @else
            <p class="text-sm text-text-muted">{{ __('There are no tags yet.') }}</p>
        @endif
    </x-ui.card>

    <x-ui.card :title="__('History')">
        <ul class="divide-y divide-border-primary text-sm">
            @foreach ($history as $entry)
                <li wire:key="revision-{{ $entry->id }}" class="py-2">
                    <span class="font-medium">{{ __("panel.action.{$entry->action}") }}</span>
                    <time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->isoFormat('lll') }}</time>
                    {{ $entry->admin->name ?? $entry->user->name ?? __('the system') }}
                    @if ($entry->revisionable_type !== $institution->getMorphClass())
                        ({{ __('program') }} {{ $entry->after['name'] ?? $entry->before['name'] ?? $entry->revisionable_id }})
                    @endif
                    @if ($entry->action === 'updated')
                        <ul class="mt-1 text-text-muted">
                            @foreach ($entry->after as $field => $value)
                                <li class="break-words">{{ Labels::field($field) }}: <del>{{ Labels::value($field, $entry->before[$field] ?? null) }}</del> → <ins class="no-underline">{{ Labels::value($field, $value) }}</ins></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-ui.card>

    @can('delete')
        <div class="flex flex-wrap gap-3">
            @if ($institution->isActive())
                <x-ui.button variant="secondary" wire:click="$set('deactivating', true)">{{ __('Deactivate institution') }}</x-ui.button>
            @else
                <x-ui.button variant="secondary" wire:click="ask('activate')">{{ __('Activate institution') }}</x-ui.button>
            @endif
            <x-ui.button variant="danger" wire:click="ask('delete')">{{ __('Delete institution') }}</x-ui.button>
        </div>

        <x-ui.modal wire:model="deactivating" :title="__('Deactivate institution')">
            <form wire:submit="deactivate" class="space-y-4">
                <p class="text-sm">{{ __('This hides the institution and its programs from the public. You can still edit it, and activate it again. The public downloads change at the next rebuild, which you can start on the Institutions page.') }}</p>
                <x-ui.field type="textarea" wire:model="reason" maxlength="500" :label="__('Reason')" :hint="__('Only staff can see this.')" required />
                <x-ui.button type="submit" variant="danger">{{ __('Deactivate') }}</x-ui.button>
            </form>
        </x-ui.modal>
    @endcan

    <x-ui.modal wire:model="editingProgram" :title="$programId ? __('Edit program') : __('Add a program')">
        <form wire:submit="saveProgram" class="space-y-4">
            <x-institution.program path="program" />
            <x-ui.button type="submit">{{ __('Save') }}</x-ui.button>
        </form>
    </x-ui.modal>

    <x-ui.confirm :question="$this->question" />
</div>
