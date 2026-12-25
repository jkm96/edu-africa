<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institution\CreateInstitutionRequest;
use App\Http\Requests\Institution\InstitutionQueryRequest;
use App\Http\Requests\Institution\UpdateInstitutionRequest;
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
        return $this->institutionService->index($queryRequest);
    }

    /**
     * Create an institution.
     *
     * @authenticated
     */
    public function store(CreateInstitutionRequest $request)
    {
        return $this->institutionService->store($request);
    }

    /**
     * Show an institution.
     */
    public function show(string $id)
    {
        return $this->institutionService->show($id);
    }

    /**
     * Update an institution.
     *
     * @authenticated
     */
    public function update(UpdateInstitutionRequest $request, string $id)
    {
        return $this->institutionService->update($request, $id);
    }

    /**
     * Delete an institution.
     *
     * @authenticated
     */
    public function destroy(string $id)
    {
        return $this->institutionService->delete($id);
    }

    /**
     * List an institution's programs.
     */
    public function programs(string $id)
    {
        return $this->institutionService->programs($id);
    }

    /**
     * Restore a deleted institution and its programs.
     *
     * @authenticated
     */
    public function restore(string $id)
    {
        return $this->institutionService->restore($id);
    }
}
