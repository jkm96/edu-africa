<?php

namespace App\Livewire\Admin;

use App\Models\Institution;
use App\Services\Institution\InstitutionServiceInterface;
use App\Utils\Traits\RecordFilterTrait;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class Institutions extends AdminComponent
{
    use RecordFilterTrait, WithPagination;

    protected string $ability = 'write';

    #[Url]
    public string $search = '';

    #[Url]
    public string $country = '';

    #[Url]
    public bool $deleted = false;

    public function updated(): void
    {
        $this->resetPage();
    }

    public function restore(int $id, InstitutionServiceInterface $institutions): void
    {
        $this->authorize('delete');
        $this->toastResponse($institutions->restore($id));
    }

    public function render()
    {
        $query = Institution::with('location')->when($this->deleted, fn ($query) => $query->onlyTrashed());
        $this->applyInstitutionFilters($query, ['search_term' => $this->search, 'country' => $this->country]);

        return view('livewire.admin.institutions', [
            'institutions' => $query->orderBy('name')->paginate(25),
        ])->title(__('Institutions'));
    }
}
