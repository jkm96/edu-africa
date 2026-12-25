<?php

namespace App\Services\Location;

use App\Support\ServiceResponse;

interface LocationServiceInterface
{
    /** data: LengthAwarePaginator<Location> */
    public function index(array $filters): ServiceResponse;

    /** data: Location */
    public function store(array $data): ServiceResponse;

    /** data: Location */
    public function show(string $id): ServiceResponse;

    /** data: Location */
    public function update(array $data, string $id): ServiceResponse;

    public function destroy(string $id): ServiceResponse;
}
