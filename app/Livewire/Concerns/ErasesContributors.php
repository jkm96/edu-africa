<?php

namespace App\Livewire\Concerns;

use App\Services\Account\ErasureService;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

/**
 * Erases a contributor on request. The view needs <x-legal.remaining :places="$remaining" />.
 */
trait ErasesContributors
{
    public bool $showingRemaining = false;

    /** @var list<string> Where the address still appears */
    #[Locked]
    public array $remaining = [];

    public function erase(string $email, ErasureService $erasure): void
    {
        $this->authorize('manage-users');
        $email = Str::lower(trim($email));

        if (! $this->toastResponse($erasure->erase($email))) {
            return;
        }

        $this->erased();
        $search = $erasure->remaining($email);

        if ($this->toastOnFailure($search)) {
            $this->remaining = $search->data;
            $this->showingRemaining = $this->remaining !== [];
        }
    }

    /**
     * Runs after someone was erased.
     */
    protected function erased(): void {}

    /**
     * @return array{title: string, message: string}
     */
    protected function eraseQuestion(): array
    {
        return ['title' => __('Erase personal data'), 'message' => __('Erase :email? This deletes the account and unconfirmed submissions, and unlinks the others from this person. Published data stays. This cannot be undone.', [
            'email' => $this->askedArguments['email'] ?? '',
        ])];
    }
}
