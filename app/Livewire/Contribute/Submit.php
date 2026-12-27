<?php

namespace App\Livewire\Contribute;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Livewire\Forms\InstitutionForm;
use App\Models\Institution;
use App\Models\Submission;
use App\Services\Submission\SubmissionIntake;
use App\Utils\Enums\SubmissionKind;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The form for a new institution, in steps, and for a correction, on one page.
 */
#[Layout('components.layouts.contribute')]
class Submit extends Component
{
    use HandlesServiceResponse;

    public const STEPS = 4;

    #[Locked]
    public ?Institution $institution = null;

    public InstitutionForm $form;

    #[Locked]
    public int $step = 1;

    public string $email = '';

    public bool $accepted = false;

    /** Hidden from people. Only simple bots fill it in. */
    public string $nickname = '';

    #[Locked]
    public string $reference = '';

    #[Locked]
    public string $message = '';

    public function mount(?Institution $institution = null): void
    {
        $this->institution = $institution?->exists ? $institution : null;
        abort_if($this->institution?->isActive() === false, 404);
        $this->institution ? $this->form->fillFrom($this->institution) : $this->form->start();

        $previous = $this->previous((string) request()->string('copy'));

        if ($previous !== null) {
            $this->form->fillFromSubmission($previous);
        } elseif ($this->institution === null) {
            $this->form->data['name'] = Str::limit((string) request()->string('name'), 255, '');
        }
    }

    public function addProgram(): void
    {
        $this->form->addProgram();
    }

    public function removeProgram(int $index): void
    {
        $this->form->removeProgram($index);
    }

    public function next(): void
    {
        try {
            $this->form->complete();
        } catch (ValidationException $e) {
            $errors = array_filter($e->errors(), fn ($key) => self::stepOf($key) <= $this->step, ARRAY_FILTER_USE_KEY);

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
        }

        $this->resetErrorBag();
        $this->step = min($this->step + 1, self::STEPS);
        $this->dispatch('step-changed');
    }

    public function back(): void
    {
        $this->resetErrorBag();
        $this->step = max($this->step - 1, 1);
        $this->dispatch('step-changed');
    }

    public function send(SubmissionIntake $intake): void
    {
        $user = Auth::user();

        if ($user !== null) {
            $this->authorize('submit');
        }

        try {
            $payload = $this->institution ? $this->form->changes($this->institution) : $this->form->complete();
        } catch (ValidationException $e) {
            // Go back to where the first problem is.
            $this->step = min(array_map(self::stepOf(...), array_keys($e->errors())));
            throw $e;
        }

        $source = $this->form->source();
        $this->validate([
            'email' => $user ? [] : ['required', 'email', 'max:255'],
            'accepted' => ['accepted'],
            'nickname' => ['prohibited'],
        ], [
            'accepted.accepted' => __('You must agree before you can send this.'),
            'nickname.prohibited' => __('Leave the hidden field empty.'),
        ]);

        $response = $intake->submit($payload, $this->institution, $source, $user, $user ? null : $this->email, request()->ip());

        if ($this->toastOnFailure($response)) {
            $this->reference = $response->data->reference;
            $this->message = $response->message;
            $this->dispatch('step-changed');
        }
    }

    private static function stepOf(string $key): int
    {
        return match (true) {
            str_starts_with($key, 'form.data.location') => 2,
            str_starts_with($key, 'form.data.programs') => 3,
            str_starts_with($key, 'form.data') => 1,
            default => 4,
        };
    }

    /**
     * The user's own earlier submission, to send again with changes.
     */
    private function previous(string $reference): ?Submission
    {
        $previous = Auth::check() && Str::isUlid($reference)
            ? Submission::where('reference', $reference)->where('user_id', Auth::id())->first()
            : null;
        $fits = $previous !== null && ($this->institution === null
            ? $previous->kind === SubmissionKind::CREATE
            : $previous->institution_id === $this->institution->id);

        return $fits ? $previous : null;
    }

    public function render()
    {
        return view('livewire.contribute.submit')->title($this->institution
            ? __('Correct :name', ['name' => $this->institution->name])
            : __('Add an institution'));
    }
}
