<?php

namespace App\Http\Requests\Institution;

use App\Utils\Enums\AccreditationStatus;
use App\Utils\Enums\InstitutionType;
use App\Utils\Enums\OwnershipType;
use App\Utils\Enums\ProgramLevel;
use App\Utils\Enums\ProgramMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitInstitutionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('institutions', 'name')],
            'type' => ['required', Rule::enum(InstitutionType::class)],
            'accreditation_status' => ['nullable', Rule::enum(AccreditationStatus::class)],
            'ownership_type' => ['required', Rule::enum(OwnershipType::class)],
            'founded_year' => ['nullable', 'integer', 'min:800', 'max:'.date('Y')],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'logo_url' => ['nullable', 'url:http,https', 'max:255'],

            'location' => ['required', 'array'],
            'location.country' => ['required', 'string', 'max:255'],
            'location.region' => ['nullable', 'string', 'max:255'],
            'location.city' => ['nullable', 'string', 'max:255'],
            'location.postal_code' => ['nullable', 'string', 'max:50'],
            'location.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'location.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location.timezone' => ['nullable', 'string', 'max:255'],

            'programs' => ['nullable', 'array', 'max:50'],
            'programs.*.name' => ['required', 'string', 'max:255'],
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
