<?php

namespace App\Services\Program;

use App\Http\Requests\Program\ProgramQueryRequest;
use App\Http\Requests\Program\UpsertProgramRequest;
use App\Http\Resources\ProgramResource;
use App\Models\Institution;
use App\Models\Program;
use App\Utils\Helpers\ResponseHelpers;
use App\Utils\Traits\RecordFilterTrait;
use Illuminate\Validation\ValidationException;

class ProgramService implements ProgramServiceInterface
{
    use RecordFilterTrait;

    public function index(ProgramQueryRequest $queryRequest)
    {
        $filters = $queryRequest->validated();
        $query = Program::visible()->with($this->includes($filters));

        $this->applyProgramFilters($query, $filters);
        $this->applySort($query, $filters);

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

        $this->ensureNameIsFree($institution, $data['name']);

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

        $this->ensureNameIsFree($institution, $data['name'] ?? $program->name, $program);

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

    private function ensureNameIsFree(Institution $institution, string $name, ?Program $except = null): void
    {
        $taken = $institution->programs()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'name' => 'The program name already exists in this institution.',
            ]);
        }
    }
}
