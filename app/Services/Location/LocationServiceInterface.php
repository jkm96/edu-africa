<?php

namespace App\Services\Location;

use App\Http\Requests\Location\CreateLocationRequest;
use App\Http\Requests\Location\LocationQueryRequest;
use App\Http\Requests\Location\UpdateLocationRequest;

interface LocationServiceInterface
{
    public function store(CreateLocationRequest $createLocationRequest);

    public function retrieveLocations(LocationQueryRequest $queryRequest);

    public function show(string $id);

    public function update(UpdateLocationRequest $request, string $id);

    public function destroy(string $id);
}
