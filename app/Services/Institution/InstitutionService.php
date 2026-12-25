<?php

namespace App\Services\Institution;

use App\Http\Requests\Institution\CreateInstitutionRequest;
use App\Http\Requests\Institution\InstitutionQueryRequest;
use App\Http\Requests\Institution\UpdateInstitutionRequest;
use App\Http\Resources\InstitutionResource;
use App\Http\Resources\ProgramResource;
use App\Models\Institution;
use App\Utils\Helpers\ResponseHelpers;
use App\Utils\Traits\RecordFilterTrait;

class InstitutionService implements InstitutionServiceInterface
{
    use RecordFilterTrait;

    public function index(InstitutionQueryRequest $queryRequest)
    {
        $filters = $queryRequest->validated();
        $query = Institution::with(['location', ...$this->includes($filters)]);

        $this->applyInstitutionFilters($query, $filters);
        $this->applySort($query, $filters);

        $institutions = $query->paginate($filters['page_size'] ?? 10, ['*'], 'page', $filters['page_number'] ?? 1);

        return ResponseHelpers::ConvertToPagedJsonResponseWrapper(
            InstitutionResource::collection($institutions->items()),
            'Institutions retrieved successfully',
            200,
            $institutions
        );
    }

    public function store(CreateInstitutionRequest $request)
    {
        $institution = Institution::create($request->validated());

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            new InstitutionResource($institution),
            'Institution created successfully',
            201
        );
    }

    public function show(string $idOrSlug)
    {
        $institution = Institution::findByIdOrSlugOrFail($idOrSlug)->load('location', 'programs', 'contacts', 'tags');

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            new InstitutionResource($institution),
            'Institution retrieved successfully',
            200
        );
    }

    public function update(UpdateInstitutionRequest $request, string $id)
    {
        $institution = Institution::findByIdOrSlugOrFail($id);
        $institution->update($request->validated());

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            new InstitutionResource($institution),
            'Institution updated successfully',
            200
        );
    }

    public function delete(string $id)
    {
        $institution = Institution::findByIdOrSlugOrFail($id);
        $institution->delete();

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            ['name' => $institution->name],
            'Institution deleted successfully',
            200
        );
    }

    public function restore(string $id)
    {
        $institution = Institution::onlyTrashed()->findOrFail($id);
        $institution->restore();

        return ResponseHelpers::ConvertToJsonResponseWrapper(
            new InstitutionResource($institution),
            'Institution restored successfully',
            200
        );
    }

    public function programs(string $id)
    {
        return ResponseHelpers::ConvertToJsonResponseWrapper(
            ProgramResource::collection(Institution::findByIdOrSlugOrFail($id)->programs),
            'Programs retrieved successfully',
            200
        );
    }
}
