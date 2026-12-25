<?php

namespace App\Services\Program;

use App\Support\ServiceResponse;

interface ProgramServiceInterface
{
    /** data: LengthAwarePaginator<Program> */
    public function index(array $filters): ServiceResponse;

    /** data: Program */
    public function store(array $data): ServiceResponse;

    /** data: Program with its institution loaded */
    public function show(string $idOrSlug): ServiceResponse;

    /** data: Program */
    public function update(array $data, string $idOrSlug): ServiceResponse;

    public function destroy(string $idOrSlug): ServiceResponse;
}
