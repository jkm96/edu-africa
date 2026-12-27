<?php

namespace App\Livewire\Admin;

use App\Jobs\RebuildExports;
use App\Models\Institution;
use App\Services\Institution\InstitutionServiceInterface;
use App\Utils\Traits\RecordFilterTrait;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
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

    #[Url]
    public bool $deactivated = false;

    public function updated(): void
    {
        $this->resetPage();
    }

    public function restore(int $id, InstitutionServiceInterface $institutions): void
    {
        $this->authorize('delete');
        $this->toastResponse($institutions->restore($id));
    }

    public function rebuildDownloads(): void
    {
        $this->authorize('delete');
        RebuildExports::dispatch();
        $this->toast(__('The downloads are being rebuilt. This can take a minute.'));
    }

    public function render()
    {
        $query = Institution::with('location')
            ->when($this->deleted, fn ($query) => $query->onlyTrashed())
            ->when($this->deactivated, fn ($query) => $query->whereNotNull('deactivated_at'));
        $this->applyInstitutionFilters($query, ['search_term' => $this->search, 'country' => $this->country]);

        return view('livewire.admin.institutions', [
            'institutions' => $query->orderBy('name')->paginate(25),
            'downloadsBuilt' => $this->downloadsBuilt(),
        ])->title(__('Institutions'));
    }

    private function downloadsBuilt(): ?Carbon
    {
        $file = 'exports/programs.json'; // Written last.

        return Storage::disk('local')->exists($file) ? Carbon::createFromTimestamp(Storage::disk('local')->lastModified($file)) : null;
    }
}
