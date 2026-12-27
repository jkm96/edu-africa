<?php

namespace App\Services\Institution;

use App\Exceptions\ApiException;
use App\Models\Institution;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Traits\RecordFilterTrait;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class InstitutionService extends BaseService implements InstitutionServiceInterface
{
    use RecordFilterTrait;

    public function index(array $filters): ServiceResponse
    {
        return $this->execute(function () use ($filters) {
            $query = Institution::active()->with(['location', ...$this->includes($filters)]);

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
            fn () => Institution::findActiveOrFail($idOrSlug)->load('location', 'programs', 'contacts', 'tags'),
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

    public function deactivate(int $id, string $reason): ServiceResponse
    {
        return $this->execute(function () use ($id, $reason) {
            $institution = Institution::findOrFail($id);

            if (! $institution->isActive()) {
                throw ApiException::conflict(__('This institution is already deactivated.'));
            }

            $institution->forceFill(['deactivated_at' => now(), 'deactivation_reason' => $reason])->save();
            Cache::forget('homepage.catalogue');

            return $institution;
        }, __('Unable to deactivate the institution'), __('Institution deactivated'));
    }

    public function activate(int $id): ServiceResponse
    {
        return $this->execute(function () use ($id) {
            $institution = Institution::findOrFail($id);
            $institution->forceFill(['deactivated_at' => null, 'deactivation_reason' => null])->save();
            Cache::forget('homepage.catalogue');

            return $institution;
        }, __('Unable to activate the institution'), __('Institution activated'));
    }

    public function programs(string $idOrSlug): ServiceResponse
    {
        return $this->execute(
            fn () => Institution::findActiveOrFail($idOrSlug)->programs,
            'Unable to retrieve programs',
            'Programs retrieved successfully'
        );
    }
}
