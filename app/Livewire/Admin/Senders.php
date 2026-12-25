<?php

namespace App\Livewire\Admin;

use App\Services\User\UserService;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Everyone who sent a submission, with or without an account. Staff are under Team.
 */
class Senders extends AdminComponent
{
    use WithPagination;

    protected string $ability = 'manage-users';

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(UserService $users)
    {
        return view('livewire.admin.senders', [
            'senders' => $users->senders($this->search ?: null)->data,
        ])->title(__('Users'));
    }
}
