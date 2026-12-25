<?php

namespace App\Services\Location;

use App\Exceptions\ApiException;
use App\Models\Location;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Traits\RecordFilterTrait;

class LocationService extends BaseService implements LocationServiceInterface
{
    use RecordFilterTrait;

    public function index(array $filters): ServiceResponse
    {
        return $this->execute(function () use ($filters) {
            $query = Location::query();

            $this->applyLocationSearchTermFilter($query, $filters['search_term'] ?? null);
            $this->applySort($query, $filters);

            return $query->paginate($filters['page_size'] ?? 10, ['*'], 'page', $filters['page_number'] ?? 1);
        }, 'Unable to retrieve locations', 'Locations retrieved successfully');
    }

    public function store(array $data): ServiceResponse
    {
        return $this->execute(
            fn () => Location::create($data),
            'Unable to create the location',
            'Location added successfully'
        );
    }

    public function show(string $id): ServiceResponse
    {
        return $this->execute(
            fn () => Location::findOrFail($id),
            'Unable to retrieve the location',
            'Location retrieved successfully'
        );
    }

    public function update(array $data, string $id): ServiceResponse
    {
        return $this->execute(function () use ($data, $id) {
            $location = Location::findOrFail($id);
            $location->update($data);

            return $location;
        }, 'Unable to update the location', 'Location updated successfully');
    }

    public function destroy(string $id): ServiceResponse
    {
        return $this->execute(function () use ($id) {
            $location = Location::findOrFail($id);

            // The foreign key cascades, so deleting a used location would delete its institutions,
            // including soft-deleted ones that could still be restored.
            if ($location->institutions()->withTrashed()->exists()) {
                throw ApiException::conflict('Location is used by one or more institutions');
            }

            $location->delete();
        }, 'Unable to delete the location', 'Location deleted successfully');
    }
}
