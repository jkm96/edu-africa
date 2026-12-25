<?php

namespace App\Services\Institution;

use App\Models\Institution;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Traits\RecordFilterTrait;
use Illuminate\Support\Facades\DB;

class InstitutionService extends BaseService implements InstitutionServiceInterface
{
    use RecordFilterTrait;

    public function index(array $filters): ServiceResponse
    {
        return $this->execute(function () use ($filters) {
            $query = Institution::with(['location', ...$this->includes($filters)]);

            $this->applyInstitutionFilters($query, $filters);
            $this->applySort($query, $filters);

            return $query->paginate($filters['page_size'] ?? 10, ['*'], 'page', $filters['page_number'] ?? 1);
        }, 'Unable to retrieve institutions', 'Institutions retrieved successfully');
    }

    public function store(array $data): ServiceResponse
    {
        return $this->execute(
            fn () => Institution::create($data),
            'Unable to create the institution',
            'Institution created successfully'
        );
    }

    public function storeComplete(array $data): ServiceResponse
    {
        return $this->execute(
            fn () => DB::transaction(fn () => Institution::createComplete($data)),
            'Unable to create the institution',
            'Institution created successfully'
        );
    }

    public function show(string $idOrSlug): ServiceResponse
    {
        return $this->execute(
            fn () => Institution::findByIdOrSlugOrFail($idOrSlug)->load('location', 'programs', 'contacts', 'tags'),
            'Unable to retrieve the institution',
            'Institution retrieved successfully'
        );
    }

    public function update(array $data, string $idOrSlug): ServiceResponse
    {
        return $this->execute(function () use ($data, $idOrSlug) {
            $institution = Institution::findByIdOrSlugOrFail($idOrSlug);
            $institution->update($data);

            return $institution;
        }, 'Unable to update the institution', 'Institution updated successfully');
    }

    public function delete(string $idOrSlug): ServiceResponse
    {
        return $this->execute(function () use ($idOrSlug) {
            $institution = Institution::findByIdOrSlugOrFail($idOrSlug);
            $institution->delete();

            return ['name' => $institution->name];
        }, 'Unable to delete the institution', 'Institution deleted successfully');
    }

    public function restore(int $id): ServiceResponse
    {
        return $this->execute(function () use ($id) {
            $institution = Institution::onlyTrashed()->findOrFail($id);
            $institution->restore();

            return $institution;
        }, 'Unable to restore the institution', 'Institution restored successfully');
    }

    public function programs(string $idOrSlug): ServiceResponse
    {
        return $this->execute(
            fn () => Institution::findByIdOrSlugOrFail($idOrSlug)->programs,
            'Unable to retrieve programs',
            'Programs retrieved successfully'
        );
    }
}
