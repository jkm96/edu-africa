<?php

namespace App\Http\Requests\Institution;

use App\Http\Requests\Shared\BaseQueryRequest;
use App\Utils\Countries;
use App\Utils\Enums\AccreditationStatus;
use App\Utils\Enums\InstitutionType;
use App\Utils\Enums\OwnershipType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class InstitutionQueryRequest extends BaseQueryRequest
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
        return $this->commonRules(['name', 'founded_year', 'created_at', 'updated_at'], ['programs', 'contacts', 'tags']) + [
            'location' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', Rule::in(Countries::codes())],
            'region' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::enum(InstitutionType::class)],
            'ownership_type' => ['nullable', Rule::enum(OwnershipType::class)],
            'accreditation_status' => ['nullable', Rule::enum(AccreditationStatus::class)],
            'tag' => ['nullable', 'string', 'max:100'],
        ];
    }
}
