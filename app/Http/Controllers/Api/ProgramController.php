<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Program\ProgramQueryRequest;
use App\Http\Requests\Program\UpsertProgramRequest;
use App\Http\Resources\ProgramResource;
use App\Services\Program\ProgramServiceInterface;

/**
 * @group Programs
 *
 * APIs for managing an institution programs
 */
class ProgramController extends Controller
{
    public function __construct(private ProgramServiceInterface $programService) {}

    /**
     * List programs.
     */
    public function index(ProgramQueryRequest $queryRequest)
    {
        return $this->respond($this->programService->index($queryRequest->validated()), ProgramResource::class);
    }

    /**
     * Create a program.
     *
     * @authenticated
     */
    public function store(UpsertProgramRequest $request)
    {
        return $this->respond($this->programService->store($request->validated()), ProgramResource::class, 201);
    }

    /**
     * Show a program.
     */
    public function show(string $id)
    {
        return $this->respond($this->programService->show($id), ProgramResource::class);
    }

    /**
     * Update a program.
     *
     * @authenticated
     */
    public function update(UpsertProgramRequest $request, string $id)
    {
        return $this->respond($this->programService->update($request->validated(), $id), ProgramResource::class);
    }

    /**
     * Delete a program.
     *
     * @authenticated
     */
    public function destroy(string $id)
    {
        return $this->respond($this->programService->destroy($id));
    }
}
