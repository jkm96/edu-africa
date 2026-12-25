<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institution\CreateInstitutionRequest;
use App\Http\Requests\Institution\InstitutionQueryRequest;
use App\Http\Requests\Institution\UpdateInstitutionRequest;
use App\Http\Resources\InstitutionResource;
use App\Http\Resources\ProgramResource;
use App\Models\Institution;
use App\Services\Institution\InstitutionServiceInterface;

/**
 * @group Institutions
 *
 * APIs for managing institutions
 */
class InstitutionController extends Controller
{
    public function __construct(
        protected InstitutionServiceInterface $institutionService
    ) {}

    /**
     * List institutions.
     */
    public function index(InstitutionQueryRequest $queryRequest)
    {
        return $this->respond($this->institutionService->index($queryRequest->validated()), InstitutionResource::class);
    }

    /**
     * Create an institution.
     *
     * @authenticated
     */
    public function store(CreateInstitutionRequest $request)
    {
        return $this->respond($this->institutionService->store($request->validated()), InstitutionResource::class, 201);
    }

    /**
     * Show an institution.
     */
    public function show(string $id)
    {
        return $this->respond($this->institutionService->show($id), InstitutionResource::class);
    }

    /**
     * Update an institution.
     *
     * @authenticated
     */
    public function update(UpdateInstitutionRequest $request, string $id)
    {
        return $this->respond($this->institutionService->update($request->validated(), $id), InstitutionResource::class);
    }

    /**
     * Delete an institution.
     *
     * @authenticated
     */
    public function destroy(string $id)
    {
        return $this->respond($this->institutionService->delete($id));
    }

    /**
     * List an institution's programs.
     */
    public function programs(string $id)
    {
        return $this->respond($this->institutionService->programs($id), ProgramResource::class);
    }

    /**
     * Restore a deleted institution and its programs.
     *
     * @authenticated
     */
    public function restore(int $id)
    {
        return $this->respond($this->institutionService->restore($id), InstitutionResource::class);
    }
}
