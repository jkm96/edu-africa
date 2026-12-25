<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Location\CreateLocationRequest;
use App\Http\Requests\Location\LocationQueryRequest;
use App\Http\Requests\Location\UpdateLocationRequest;
use App\Services\Location\LocationServiceInterface;

/**
 * @group Locations
 *
 * APIs for managing locations
 */
class LocationController extends Controller
{
    public function __construct(protected LocationServiceInterface $locationService) {}

    /**
     * List locations.
     */
    public function index(LocationQueryRequest $queryRequest)
    {
        return $this->locationService->retrieveLocations($queryRequest);
    }

    /**
     * Create a location.
     *
     * @authenticated
     */
    public function store(CreateLocationRequest $request)
    {
        return $this->locationService->store($request);
    }

    /**
     * Show a location.
     */
    public function show(string $id)
    {
        return $this->locationService->show($id);
    }

    /**
     * Update a location.
     *
     * @authenticated
     */
    public function update(UpdateLocationRequest $request, string $id)
    {
        return $this->locationService->update($request, $id);
    }

    /**
     * Remove a location that no institution uses.
     *
     * @authenticated
     */
    public function destroy(string $id)
    {
        return $this->locationService->destroy($id);
    }
}
