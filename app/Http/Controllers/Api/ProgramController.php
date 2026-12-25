<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Program\ProgramQueryRequest;
use App\Http\Requests\Program\UpsertProgramRequest;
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
        return $this->programService->index($queryRequest);
    }

    /**
     * Create a program.
     *
     * @authenticated
     */
    public function store(UpsertProgramRequest $request)
    {
        return $this->programService->store($request);
    }

    /**
     * Show a program.
     */
    public function show(string $id)
    {
        return $this->programService->show($id);
    }

    /**
     * Update a program.
     *
     * @authenticated
     */
    public function update(UpsertProgramRequest $request, string $id)
    {
        return $this->programService->update($request, $id);
    }

    /**
     * Delete a program.
     *
     * @authenticated
     */
    public function destroy(string $id)
    {
        return $this->programService->destroy($id);
    }
}
