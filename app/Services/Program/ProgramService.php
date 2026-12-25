<?php

namespace App\Services\Program;

use App\Http\Requests\Program\ProgramQueryRequest;
use App\Http\Requests\Program\UpsertProgramRequest;
use App\Http\Resources\ProgramResource;
use App\Models\Institution;
use App\Models\Program;
use App\Utils\Helpers\ResponseHelpers;
use App\Utils\Traits\RecordFilterTrait;
use Illuminate\Http\JsonResponse;

class ProgramService implements ProgramServiceInterface
{
    use RecordFilterTrait;

    public function index(ProgramQueryRequest $queryRequest)
    {
        $filters = $queryRequest->validated();
        $query = Program::visible()->orderBy('created_at', 'desc')->orderBy('id', 'desc');

        $this->applyProgramFilters($query, $filters);

        $programs = $query->paginate($filters['page_size'] ?? 10, ['*'], 'page', $filters['page_number'] ?? 1);

        return ResponseHelpers::ConvertToPagedJsonResponseWrapper(
            ProgramResource::collection($programs->items()),
            'Programs retrieved successfully',
            200,
            $programs
        );
    }

    public function store(UpsertProgramRequest $request)
    {
        $data = $request->validated();
        $institution = Institution::findByIdOrSlugOrFail($data['institution_id']);
        $data['institution_id'] = $institution->id;

        if ($this->nameIsTaken($institution, $data['name'])) {
            return $this->duplicateNameResponse($institution);
        }

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            new ProgramResource(Program::create($data)),
            'Program created successfully',
            201
        );
    }

    public function show($id)
    {
        return ResponseHelpers::ConvertToJsonResponseWrapper(
            new ProgramResource(Program::findByIdOrSlugOrFail($id)->load('institution')),
            'Program retrieved successfully',
            200
        );
    }

    public function update(UpsertProgramRequest $request, $id)
    {
        $program = Program::findByIdOrSlugOrFail($id);
        $data = $request->validated();

        $institution = Institution::findByIdOrSlugOrFail($data['institution_id'] ?? $program->institution_id);
        $data['institution_id'] = $institution->id;

        if ($this->nameIsTaken($institution, $data['name'] ?? $program->name, $program)) {
            return $this->duplicateNameResponse($institution);
        }

        $program->update($data);

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            new ProgramResource($program),
            'Program updated successfully',
            200
        );
    }

    public function destroy($id)
    {
        Program::findByIdOrSlugOrFail($id)->delete();

        return ResponseHelpers::ConvertToJsonResponseWrapper(null, 'Program deleted successfully', 200);
    }

    private function nameIsTaken(Institution $institution, string $name, ?Program $except = null): bool
    {
        return $institution->programs()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))
            ->exists();
    }

    private function duplicateNameResponse(Institution $institution): JsonResponse
    {
        return ResponseHelpers::ConvertToJsonResponseWrapper(
            [
                'error' => 'The program name already exists in this institution.',
                'institution_name' => $institution->name,
            ],
            'Validation failed',
            422
        );
    }
}
