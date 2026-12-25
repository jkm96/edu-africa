<?php

namespace App\Utils\Traits;

use App\Utils\Countries;
use Illuminate\Support\Carbon;

trait RecordFilterTrait
{
    /**
     * @return void
     */
    private function applyInstitutionFilters($query, $params)
    {
        foreach (['type', 'ownership_type', 'accreditation_status'] as $field) {
            if (! empty($params[$field])) {
                $query->where($field, $params[$field]);
            }
        }

        $place = array_filter(array_intersect_key($params, array_flip(['country', 'region', 'city'])));

        if ($place) {
            $query->whereHas('location', fn ($q) => $q->where($place));
        }

        if (! empty($params['tag'])) {
            $query->whereHas('tags', fn ($q) => $q->where('slug', $params['tag']));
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
                $query->whereIn('country', [...Countries::matching($searchTerm), strtoupper($searchTerm)])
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

    /**
     * Apply updated_since and sort. A leading minus sorts in descending order.
     */
    private function applySort($query, array $filters): void
    {
        if (! empty($filters['updated_since'])) {
            $query->where('updated_at', '>=', Carbon::parse($filters['updated_since'])->setTimezone(config('app.timezone')));
        }

        $sort = $filters['sort'] ?? '-created_at';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        // The ID keeps the order stable between pages.
        $query->orderBy(ltrim($sort, '-'), $direction)->orderBy('id', $direction);
    }

    private function includes(array $filters): array
    {
        return array_filter(explode(',', $filters['include'] ?? ''));
    }
}
