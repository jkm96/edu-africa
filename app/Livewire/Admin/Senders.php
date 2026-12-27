<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ConfirmsActions;
use App\Livewire\Concerns\ErasesContributors;
use App\Services\User\UserService;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Everyone who sent a submission, with or without an account. Staff are under Team.
 */
class Senders extends AdminComponent
{
    use ConfirmsActions, ErasesContributors, WithPagination;

    protected string $ability = 'manage-users';

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    protected function confirmations(): array
    {
        return ['erase' => $this->eraseQuestion()];
    }

    public function render(UserService $users)
    {
        return view('livewire.admin.senders', [
            'senders' => $users->senders($this->search ?: null)->data,
        ])->title(__('Users'));
    }
}
