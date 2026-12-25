<?php

namespace App\Services\Institution;

use App\Http\Requests\Institution\CreateInstitutionRequest;
use App\Http\Requests\Institution\InstitutionQueryRequest;
use App\Http\Requests\Institution\SubmitInstitutionRequest;
use App\Http\Requests\Institution\UpdateInstitutionRequest;

interface InstitutionServiceInterface
{
    public function index(InstitutionQueryRequest $queryRequest);

    public function store(CreateInstitutionRequest $request);

    public function submit(SubmitInstitutionRequest $request);

    public function show(string $idOrSlug);

    public function update(UpdateInstitutionRequest $request, string $id);

    public function delete(string $id);

    public function programs(string $id);
}
