<?php

namespace App\Services\Institution;

use App\Support\ServiceResponse;

interface InstitutionServiceInterface
{
    /** data: LengthAwarePaginator<Institution> with locations loaded */
    public function index(array $filters): ServiceResponse;

    /** data: Institution */
    public function store(array $data): ServiceResponse;

    /** Create an institution with its location and programs. data: Institution */
    public function storeComplete(array $data): ServiceResponse;

    /** data: Institution with location, programs, contacts and tags loaded */
    public function show(string $idOrSlug): ServiceResponse;

    /** data: Institution */
    public function update(array $data, string $idOrSlug): ServiceResponse;

    /** data: array{name: string} */
    public function delete(string $idOrSlug): ServiceResponse;

    /** data: Institution */
    public function restore(int $id): ServiceResponse;

    /** Hide an institution and its programs from the public. Staff can still edit it. data: Institution */
    public function deactivate(int $id, string $reason): ServiceResponse;

    /** data: Institution */
    public function activate(int $id): ServiceResponse;

    /** data: Collection<Program> */
    public function programs(string $idOrSlug): ServiceResponse;
}
