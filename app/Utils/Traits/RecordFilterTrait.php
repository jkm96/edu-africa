<?php

namespace App\Utils\Traits;

trait RecordFilterTrait
{
    use DateFilterTrait;

    /**
     * @return void
     */
    private function applyInstitutionFilters($query, $params)
    {
        if (! empty($params['type'])) {
            $query->where('type', $params['type']);
        }

        if (! empty($params['location'])) {
            $query->whereHas('location', fn ($q) => $this->applyLocationSearchTermFilter($q, $params['location']));
        }

        $searchTerm = $params['search_term'] ?? null;

        if ($searchTerm) {
            $query->where(function ($query) use ($searchTerm) {
                $query->where('name', 'like', '%'.$searchTerm.'%')
                    ->orWhere('type', 'like', '%'.$searchTerm.'%')
                    ->orWhere('slug', 'like', '%'.$searchTerm.'%')
                    ->orWhere('website_url', 'like', '%'.$searchTerm.'%');
            });
        }
    }

    /**
     * @return void
     */
    private function applyLocationSearchTermFilter($query, $searchTerm)
    {
        if ($searchTerm) {
            $query->where(function ($query) use ($searchTerm) {
                $query->where('country', 'like', '%'.$searchTerm.'%')
                    ->orWhere('region', 'like', '%'.$searchTerm.'%')
                    ->orWhere('city', 'like', '%'.$searchTerm.'%');
            });
        }
    }

    /**
     * @return void
     */
    private function applyProgramFilters($query, array $filters)
    {
        // Filtering
        if (! empty($filters['institution'])) {
            $institutionValue = $filters['institution'];

            $query->whereHas('institution', function ($q) use ($institutionValue) {
                $q->where('name', 'like', '%'.$institutionValue.'%')
                    ->orWhere('slug', 'like', '%'.$institutionValue.'%');

                if (ctype_digit($institutionValue)) {
                    $q->orWhere('id', (int) $institutionValue);
                }
            });
        }

        if (! empty($filters['level'])) {
            $query->where('level', $filters['level']);
        }

        if (! empty($filters['mode'])) {
            $query->where('mode', $filters['mode']);
        }

        // Search
        if (! empty($filters['search_term'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', '%'.$filters['search_term'].'%')
                    ->orWhere('faculty_or_school', 'like', '%'.$filters['search_term'].'%');
            });
        }
    }
}
