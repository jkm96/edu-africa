<?php

namespace App\Utils\Rules;

use App\Utils\Countries;
use App\Utils\Enums\AccreditationStatus;
use App\Utils\Enums\InstitutionType;
use App\Utils\Enums\OwnershipType;
use App\Utils\Enums\ProgramLevel;
use App\Utils\Enums\ProgramMode;
use Illuminate\Validation\Rule;

/**
 * One set of rules for direct writes, submissions and approval.
 */
class InstitutionRules
{
    /**
     * Rules for the institution's own columns, without its location.
     */
    public static function fields(bool $partial = false, ?int $ignoreId = null): array
    {
        $required = $partial ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [...$required, 'string', 'max:255', Rule::unique('institutions', 'name')->ignore($ignoreId)],
            'type' => [...$required, Rule::enum(InstitutionType::class)],
            'accreditation_status' => ['nullable', Rule::enum(AccreditationStatus::class)],
            'ownership_type' => [...$required, Rule::enum(OwnershipType::class)],
            'accreditation_body' => ['nullable', 'string', 'max:255'],
            'accreditation_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'founded_year' => ['nullable', 'integer', 'min:800', 'max:'.date('Y')],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'logo_url' => ['nullable', 'url:http,https', 'max:255'],
        ];
    }

    /**
     * The same rules for data nested under a key, such as "data" in a submission request.
     */
    public static function nestedSubmission(string $key, bool $partial = false, ?int $ignoreId = null): array
    {
        $nested = [];

        foreach (self::submission($partial, $ignoreId) as $field => $rules) {
            $nested["{$key}.{$field}"] = array_map(
                fn ($rule) => $rule === 'required_with:location' ? "required_with:{$key}.location" : $rule,
                $rules
            );
        }

        return $nested;
    }

    public static function submission(bool $partial = false, ?int $ignoreId = null): array
    {
        $rules = self::fields($partial, $ignoreId) + [
            'location' => ['required', 'array'],
            'location.country' => ['required', Rule::in(Countries::codes())],
            'location.region' => ['nullable', 'string', 'max:255'],
            'location.city' => ['nullable', 'string', 'max:255'],
            'location.postal_code' => ['nullable', 'string', 'max:50'],
            'location.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'location.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location.timezone' => ['nullable', 'string', 'max:255'],
        ];

        if ($partial) {
            $rules['location'] = ['sometimes', 'required', 'array'];
            $rules['location.country'] = ['required_with:location', Rule::in(Countries::codes())];

            return $rules;
        }

        return $rules + [
            'programs' => ['nullable', 'array', 'max:50'],
            'programs.*.name' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'programs.*.level' => ['required', Rule::enum(ProgramLevel::class)],
            'programs.*.mode' => ['nullable', Rule::enum(ProgramMode::class)],
            'programs.*.duration' => ['nullable', 'string', 'max:50'],
            'programs.*.faculty_or_school' => ['nullable', 'string', 'max:255'],
            'programs.*.entry_requirements' => ['nullable', 'string', 'max:5000'],
            'programs.*.tuition_fee' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'programs.*.currency' => ['nullable', 'string', 'max:10'],
            'programs.*.language_of_instruction' => ['nullable', 'string', 'max:100'],
        ];
    }
}
