<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ConfirmsActions;
use App\Livewire\Forms\InstitutionForm;
use App\Models\Institution;
use App\Models\Location;
use App\Models\Program;
use App\Models\Revision;
use App\Services\Contact\ContactServiceInterface;
use App\Services\Institution\InstitutionServiceInterface;
use App\Services\Program\ProgramServiceInterface;
use App\Services\Tag\TagServiceInterface;
use App\Support\ServiceResponse;
use App\Utils\Enums\ContactType;
use App\Utils\Rules\InstitutionRules;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

class InstitutionPage extends AdminComponent
{
    use ConfirmsActions;

    protected string $ability = 'write';

    #[Locked]
    public Institution $institution;

    public InstitutionForm $form;

    public string $verifiedOn = '';

    /** @var list<string> */
    public array $tags = [];

    /** @var array<string, mixed> */
    public array $program = [];

    #[Locked]
    public ?int $programId = null;

    public bool $editingProgram = false;

    /** @var array<string, string> */
    public array $contact = ['type' => 'email', 'label' => '', 'value' => ''];

    public bool $deactivating = false;

    public string $reason = '';

    public function mount(): void
    {
        $this->load();
    }

    public function save(InstitutionServiceInterface $institutions): void
    {
        $this->validate(['verifiedOn' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today']]);

        $details = ['source_url' => $this->form->source(), 'last_verified_on' => $this->verifiedOn ?: null];
        $detailsChanged = (string) $details['source_url'] !== (string) $this->institution->source_url
            || (string) $details['last_verified_on'] !== $this->storedVerifiedOn();

        // Re-verifying an institution without changing its data is allowed.
        $data = $detailsChanged && ! $this->form->isChanged($this->institution) ? [] : $this->form->changes($this->institution);

        if (isset($data['location'])) {
            $data['location_id'] = Location::match($data['location'])->id;
        }

        $response = $institutions->update(Arr::except($data, 'location') + $details, (string) $this->institution->id);

        // The page heading is outside this component, so a new name needs a new page.
        if ($response->succeeded() && isset($data['name'])) {
            session()->flash('success', $response->message);
            $this->redirectRoute('admin.institution', $this->institution);

            return;
        }

        $this->finish($response);
    }

    public function saveTags(TagServiceInterface $service): void
    {
        $this->validate(['tags' => ['array', 'max:30'], 'tags.*' => ['string', 'exists:tags,slug']]);
        $this->finish($service->sync($this->tags, (string) $this->institution->id));
    }

    public function editProgram(?int $id = null): void
    {
        $this->resetErrorBag();
        $program = $id === null ? null : $this->institution->programs()->findOrFail($id);
        $fields = array_fill_keys(array_keys($this->programRules()), '');

        $this->programId = $program?->id;
        $this->program = $program === null ? $fields : array_map(strval(...), array_merge($fields, Arr::only($program->getRawOriginal(), array_keys($fields))));
        $this->editingProgram = true;
    }

    public function saveProgram(ProgramServiceInterface $programs): void
    {
        $this->program = array_map(fn ($value) => $value === '' ? null : $value, $this->program);
        $rules = collect($this->programRules())->mapWithKeys(fn ($rules, $field) => ["program.{$field}" => $rules])->all();
        $data = $this->validate($rules)['program'] + ['institution_id' => $this->institution->id];

        if ($this->finish($this->programId === null ? $programs->store($data) : $programs->update($data, (string) $this->programId))) {
            $this->editingProgram = false;
        }
    }

    public function deleteProgram(int $id, ProgramServiceInterface $programs): void
    {
        $this->authorize('delete');
        $this->finish($programs->destroy((string) $this->institution->programs()->findOrFail($id)->id));
    }

    public function addContact(ContactServiceInterface $contacts): void
    {
        $data = $this->validate([
            'contact.type' => ['required', Rule::enum(ContactType::class)],
            'contact.label' => ['required', 'string', 'max:100'],
            'contact.value' => ['required', 'string', 'max:255', ...(($this->contact['type'] ?? '') === 'email' ? ['email'] : [])],
        ])['contact'];

        if ($this->finish($contacts->store($data, (string) $this->institution->id))) {
            $this->reset('contact');
        }
    }

    public function deleteContact(int $id, ContactServiceInterface $contacts): void
    {
        $this->finish($contacts->destroy((string) $this->institution->id, $id));
    }

    public function deactivate(InstitutionServiceInterface $institutions): void
    {
        $this->authorize('delete');
        $this->validate(['reason' => ['required', 'string', 'max:500']]);

        if ($this->finish($institutions->deactivate($this->institution->id, $this->reason))) {
            $this->reset('reason', 'deactivating');
        }
    }

    public function activate(InstitutionServiceInterface $institutions): void
    {
        $this->authorize('delete');
        $this->finish($institutions->activate($this->institution->id));
    }

    public function delete(InstitutionServiceInterface $institutions)
    {
        $this->authorize('delete');

        if ($this->toastOnFailure($response = $institutions->delete((string) $this->institution->id))) {
            session()->flash('success', $response->message);

            return $this->redirectRoute('admin.institutions');
        }
    }

    private function finish(ServiceResponse $response): bool
    {
        $this->toastResponse($response);

        if ($response->succeeded()) {
            $this->load();
        }

        return $response->succeeded();
    }

    private function load(): void
    {
        $this->institution->refresh();
        $this->form->fillFrom($this->institution);
        $this->form->source_url = (string) $this->institution->source_url;
        $this->verifiedOn = $this->storedVerifiedOn();
        $this->tags = $this->institution->tags()->pluck('slug')->all();
    }

    private function storedVerifiedOn(): string
    {
        return substr((string) $this->institution->last_verified_on, 0, 10);
    }

    /**
     * @return array<string, mixed>
     */
    private function programRules(): array
    {
        return collect(InstitutionRules::submission())
            ->filter(fn ($rules, $field) => str_starts_with($field, 'programs.*.'))
            ->mapWithKeys(fn ($rules, $field) => [
                substr($field, strlen('programs.*.')) => array_values(array_diff_key($rules, array_flip(array_keys($rules, 'distinct:ignore_case', true)))),
            ])
            ->all();
    }

    /**
     * @return array<string, array{title: string, message: string}>
     */
    protected function confirmations(): array
    {
        return [
            'activate' => ['title' => __('Activate institution'), 'message' => __('Show this institution and its programs to the public again?')],
            'delete' => ['title' => __('Delete institution'), 'message' => __('Delete this institution? You can restore it later.')],
            'deleteProgram' => ['title' => __('Delete program'), 'message' => __('Delete this program?')],
            'deleteContact' => ['title' => __('Delete contact'), 'message' => __('Delete this contact?')],
        ];
    }

    public function render(TagServiceInterface $tags)
    {
        $history = Revision::with('user', 'admin')
            ->where(fn ($query) => $query->whereMorphedTo('revisionable', $this->institution)
                ->orWhere(fn ($query) => $query
                    ->where('revisionable_type', (new Program)->getMorphClass())
                    ->whereIn('revisionable_id', $this->institution->programs()->withTrashed()->select('id'))))
            ->latest('id')->limit(50)->get();

        return view('livewire.admin.institution-page', [
            'programs' => $this->institution->programs()->orderBy('name')->get(),
            'contacts' => $this->institution->contacts()->orderBy('id')->get(),
            'allTags' => $tags->index()->data,
            'history' => $history,
        ])->title($this->institution->name);
    }
}
