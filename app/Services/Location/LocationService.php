<?php

namespace App\Services\Location;

use App\Exceptions\ApiException;
use App\Http\Requests\Location\CreateLocationRequest;
use App\Http\Requests\Location\LocationQueryRequest;
use App\Http\Requests\Location\UpdateLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Utils\Helpers\ResponseHelpers;
use App\Utils\Traits\RecordFilterTrait;

class LocationService implements LocationServiceInterface
{
    use RecordFilterTrait;

    public function store(CreateLocationRequest $createLocationRequest)
    {
        $location = Location::create($createLocationRequest->validated());

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            new LocationResource($location),
            'Location added successfully',
            201
        );
    }

    public function retrieveLocations(LocationQueryRequest $queryRequest)
    {
        $filters = $queryRequest->validated();
        $query = Location::query();

        $this->applyLocationSearchTermFilter($query, $filters['search_term'] ?? null);
        $this->applySort($query, $filters);

        $locations = $query->paginate($filters['page_size'] ?? 10, ['*'], 'page', $filters['page_number'] ?? 1);

        return ResponseHelpers::ConvertToPagedJsonResponseWrapper(
            LocationResource::collection($locations->items()),
            'Locations retrieved successfully',
            200,
            $locations
        );
    }

    public function show(string $id)
    {
        return ResponseHelpers::ConvertToJsonResponseWrapper(
            new LocationResource(Location::findOrFail($id)),
            'Location retrieved successfully',
            200
        );
    }

    public function update(UpdateLocationRequest $request, string $id)
    {
        $location = Location::findOrFail($id);
        $location->update($request->validated());

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            new LocationResource($location),
            'Location updated successfully',
            200
        );
    }

    public function destroy(string $id)
    {
        $location = Location::findOrFail($id);

        // The foreign key cascades, so deleting a used location would delete its institutions.
        if ($location->institutions()->exists()) {
            throw ApiException::conflict('Location is used by one or more institutions');
        }

        $location->delete();

        return ResponseHelpers::ConvertToJsonResponseWrapper(null, 'Location deleted successfully', 200);
    }
}
