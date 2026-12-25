<?php

namespace App\Http\Requests\Shared;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class BaseQueryRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    abstract public function rules(): array;

    /**
     * Get the validated data from the request and trim all string fields.
     *
     * @param  null  $key
     * @param  null  $default
     * @return array
     */
    public function validated($key = null, $default = null)
    {
        $validatedData = parent::validated();

        foreach ($validatedData as $key => $value) {
            if (is_string($value)) {
                $validatedData[$key] = trim($value);
            }
        }

        return $validatedData;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function commonRules(array $sortable = ['created_at', 'updated_at'], array $includable = [])
    {
        return [
            'page_size' => 'integer|min:1|max:100',
            'page_number' => 'integer|min:1',
            'sort' => ['nullable', Rule::in([...$sortable, ...array_map(fn ($field) => "-{$field}", $sortable)])],
            'updated_since' => ['nullable', 'date'],
            'include' => $includable === []
                ? ['prohibited']
                : ['nullable', 'string', 'regex:/^('.implode('|', $includable).')(,('.implode('|', $includable).'))*$/'],
            'search_term' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'page_size.min' => 'The page size must be a positive number greater than zero.',
            'page_number.min' => 'The page number must be a positive number greater than zero.',
        ];
    }

    /**
     * Descriptions for the documentation. Defining this also marks the fields as query parameters.
     */
    public function queryParameters(): array
    {
        return array_intersect_key([
            'page_size' => ['description' => 'Items per page, at most 100.', 'example' => 10],
            'page_number' => ['description' => 'Page to return.', 'example' => 1],
            'sort' => ['description' => 'Field to sort by. Put a minus in front for descending order.', 'example' => '-updated_at'],
            'updated_since' => ['description' => 'Only records changed at or after this time. Deleted records are not reported.', 'example' => '2025-01-01T00:00:00Z'],
            'include' => ['description' => 'Related data to add, separated by commas.', 'example' => 'No-example'],
            'search_term' => ['description' => 'Text to search for.', 'example' => 'No-example'],
            'location' => ['description' => 'Text to find in the country, region or city.', 'example' => 'No-example'],
            'country' => ['description' => 'ISO 3166-1 alpha-2 code. See /api/v1/countries.', 'example' => 'KE'],
            'region' => ['description' => 'Exact region.', 'example' => 'No-example'],
            'city' => ['description' => 'Exact city.', 'example' => 'No-example'],
            'type' => ['description' => 'See /api/v1/reference.', 'example' => 'No-example'],
            'ownership_type' => ['description' => 'See /api/v1/reference.', 'example' => 'No-example'],
            'accreditation_status' => ['description' => 'See /api/v1/reference.', 'example' => 'No-example'],
            'tag' => ['description' => 'Slug of a tag.', 'example' => 'No-example'],
            'institution' => ['description' => 'ID, or text to find in the name or slug.', 'example' => 'No-example'],
            'level' => ['description' => 'See /api/v1/reference.', 'example' => 'No-example'],
            'mode' => ['description' => 'See /api/v1/reference.', 'example' => 'No-example'],
        ], $this->rules());
    }
}
