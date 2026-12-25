<?php

namespace App\Livewire\Contribute;

use App\Livewire\Concerns\ConfirmsActions;
use App\Livewire\Concerns\HandlesServiceResponse;
use App\Models\Submission;
use App\Models\User;
use App\Services\Submission\SubmissionIntake;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.contribute')]
class Mine extends Component
{
    use ConfirmsActions, HandlesServiceResponse, WithPagination;

    #[Url]
    public string $batch = '';

    public function boot(): void
    {
        $this->authorize('submit');
    }

    public function withdraw(string $reference, SubmissionIntake $intake): void
    {
        $this->toastResponse($intake->withdraw($this->find($reference), $this->user()));
    }

    /**
     * Signing in by email already proved the address, so no second link is needed.
     */
    public function confirm(string $reference, SubmissionIntake $intake): void
    {
        $this->toastResponse($intake->confirm($this->find($reference)), __('Submission confirmed'));
    }

    private function find(string $reference): Submission
    {
        return $this->user()->submissions()->where('reference', $reference)->firstOrFail();
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }

    /**
     * @return array<string, array{title: string, message: string}>
     */
    protected function confirmations(): array
    {
        return [
            'withdraw' => ['title' => __('Withdraw submission'), 'message' => __('Withdraw this submission?')],
        ];
    }

    public function render()
    {
        return view('livewire.contribute.mine', [
            'submissions' => $this->user()->submissions()->with('institution')
                ->when($this->batch, fn ($query) => $query->where('batch_id', $this->batch))
                ->latest('id')->paginate(15),
        ])->title(__('My submissions'));
    }
}
