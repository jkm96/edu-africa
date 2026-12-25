<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Location\CreateLocationRequest;
use App\Http\Requests\Location\LocationQueryRequest;
use App\Http\Requests\Location\UpdateLocationRequest;
use App\Http\Resources\LocationResource;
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
        return $this->respond($this->locationService->index($queryRequest->validated()), LocationResource::class);
    }

    /**
     * Create a location.
     *
     * @authenticated
     */
    public function store(CreateLocationRequest $request)
    {
        return $this->respond($this->locationService->store($request->validated()), LocationResource::class, 201);
    }

    /**
     * Show a location.
     */
    public function show(string $id)
    {
        return $this->respond($this->locationService->show($id), LocationResource::class);
    }

    /**
     * Update a location.
     *
     * @authenticated
     */
    public function update(UpdateLocationRequest $request, string $id)
    {
        return $this->respond($this->locationService->update($request->validated(), $id), LocationResource::class);
    }

    /**
     * Remove a location that no institution uses.
     *
     * @authenticated
     */
    public function destroy(string $id)
    {
        return $this->respond($this->locationService->destroy($id));
    }
}
