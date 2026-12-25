<?php

namespace App\Services\Program;

use App\Models\Institution;
use App\Models\Program;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Traits\RecordFilterTrait;
use Illuminate\Validation\ValidationException;

class ProgramService extends BaseService implements ProgramServiceInterface
{
    use RecordFilterTrait;

    public function index(array $filters): ServiceResponse
    {
        return $this->execute(function () use ($filters) {
            $query = Program::visible()->with($this->includes($filters));

            $this->applyProgramFilters($query, $filters);
            $this->applySort($query, $filters);

            return $query->paginate($filters['page_size'] ?? 10, ['*'], 'page', $filters['page_number'] ?? 1);
        }, 'Unable to retrieve programs', 'Programs retrieved successfully');
    }

    public function store(array $data): ServiceResponse
    {
        return $this->execute(function () use ($data) {
            $institution = Institution::findByIdOrSlugOrFail($data['institution_id']);
            $this->ensureNameIsFree($institution, $data['name']);

            return Program::create(['institution_id' => $institution->id] + $data);
        }, 'Unable to create the program', 'Program created successfully');
    }

    public function show(string $idOrSlug): ServiceResponse
    {
        return $this->execute(
            fn () => Program::findByIdOrSlugOrFail($idOrSlug)->load('institution'),
            'Unable to retrieve the program',
            'Program retrieved successfully'
        );
    }

    public function update(array $data, string $idOrSlug): ServiceResponse
    {
        return $this->execute(function () use ($data, $idOrSlug) {
            $program = Program::findByIdOrSlugOrFail($idOrSlug);
            $institution = Institution::findByIdOrSlugOrFail($data['institution_id'] ?? $program->institution_id);
            $this->ensureNameIsFree($institution, $data['name'] ?? $program->name, $program);

            $program->update(['institution_id' => $institution->id] + $data);

            return $program;
        }, 'Unable to update the program', 'Program updated successfully');
    }

    public function destroy(string $idOrSlug): ServiceResponse
    {
        return $this->execute(function () use ($idOrSlug) {
            Program::findByIdOrSlugOrFail($idOrSlug)->delete();
        }, 'Unable to delete the program', 'Program deleted successfully');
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
