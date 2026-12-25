<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ConfirmsActions;
use App\Livewire\Forms\InstitutionForm;
use App\Models\Location;
use App\Models\Revision;
use App\Models\Submission;
use App\Services\Submission\SubmissionChecker;
use App\Services\Submission\SubmissionServiceInterface;
use App\Utils\Enums\SubmissionKind;
use App\Utils\Enums\SubmissionStatus;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;

class SubmissionPage extends AdminComponent
{
    use ConfirmsActions;

    #[Locked]
    public Submission $submission;

    public InstitutionForm $form;

    public string $reason = '';

    public bool $rejecting = false;

    public bool $correcting = false;

    public function approve(SubmissionServiceInterface $submissions): void
    {
        $this->review($submissions, 'approve');
    }

    public function reject(SubmissionServiceInterface $submissions): void
    {
        $this->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->review($submissions, 'reject');
        $this->rejecting = false;
    }

    public function undo(SubmissionServiceInterface $submissions): void
    {
        $this->review($submissions, 'revert');
    }

    public function edit(): void
    {
        $this->form->fillFromSubmission($this->submission);
        $this->resetErrorBag();
        $this->correcting = true;
    }

    public function addProgram(): void
    {
        $this->form->addProgram();
    }

    public function removeProgram(int $index): void
    {
        $this->form->removeProgram($index);
    }

    public function saveCorrection(SubmissionServiceInterface $submissions): void
    {
        $payload = $this->submission->kind === SubmissionKind::UPDATE && $this->submission->institution !== null
            ? $this->form->changes($this->submission->institution)
            : $this->form->complete();

        $response = $submissions->correct($this->submission, $payload, $this->form->source());

        if ($this->toastOnFailure($response)) {
            $this->submission = $response->data;
            $this->correcting = false;
            // The page heading is outside this component, so load the page again.
            session()->flash('success', $response->message);
            $this->redirectRoute('admin.submission', $this->submission);
        }
    }

    private function review(SubmissionServiceInterface $submissions, string $action): void
    {
        $response = $submissions->review($this->submission, $action, $this->user(), $this->reason);

        // On validation errors the general message alone does not say what is wrong.
        if ($response->failed() && $response->errors) {
            $response->message = implode(' ', Arr::flatten($response->errors));
        }

        $this->toastResponse($response);
        $this->submission->refresh();
    }

    /**
     * @return list<array{field: string, old: mixed, new: mixed}>
     */
    private function rows(array $payload): array
    {
        $before = $this->before();
        $rows = [];

        foreach (Arr::dot(Arr::except($payload, 'programs')) as $field => $value) {
            $rows[] = ['field' => $field, 'old' => Arr::get($before, $field), 'new' => $value];
        }

        return $rows;
    }

    /**
     * The institution's values before this correction.
     */
    private function before(): array
    {
        $institution = $this->submission->institution;

        if ($institution === null || $this->submission->kind === SubmissionKind::CREATE) {
            return [];
        }

        $values = $institution->getRawOriginal();

        if ($this->submission->status !== SubmissionStatus::PENDING) {
            $values = array_merge($values, Revision::whereMorphedTo('revisionable', $institution)
                ->where('submission_id', $this->submission->id)->oldest('id')->first()->before ?? []);
        }

        return $values + ['location' => Location::find($values['location_id'])?->getRawOriginal() ?? []];
    }

    /**
     * @return array<string, array{title: string, message: string}>
     */
    protected function confirmations(): array
    {
        return [
            'undo' => ['title' => __('Undo approval'), 'message' => __('Undo this approval? The public data changes back.')],
        ];
    }

    public function render(SubmissionChecker $checker)
    {
        $this->submission->loadMissing('user', 'admin', 'institution', 'reviewer');
        $waiting = $this->submission->status === SubmissionStatus::PENDING;

        return view('livewire.admin.submission-page', [
            'waiting' => $waiting,
            'isUpdate' => $this->submission->kind === SubmissionKind::UPDATE,
            'rows' => $this->rows($this->submission->payload),
            'matches' => $waiting ? $checker->matches($this->submission) : [],
            'queued' => $waiting ? $checker->queuedMatches($this->submission)->limit(10)->get() : [],
        ])->title($this->submission->payload['name'] ?? $this->submission->institution->name ?? __('Correction'));
    }
}
