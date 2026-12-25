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
     * Display a listing of the resource.
     */
    public function index(LocationQueryRequest $queryRequest)
    {
        return $this->locationService->retrieveLocations($queryRequest);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CreateLocationRequest $request)
    {
        return $this->locationService->store($request);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return $this->locationService->show($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateLocationRequest $request, string $id)
    {
        return $this->locationService->update($request, $id);
    }

    /**
     * Remove a location that no institution uses.
     */
    public function destroy(string $id)
    {
        return $this->locationService->destroy($id);
    }
}
