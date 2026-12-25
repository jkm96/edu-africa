<?php

namespace App\Http\Requests\Institution;

use App\Models\Institution;
use App\Utils\Enums\AccreditationStatus;
use App\Utils\Enums\InstitutionType;
use App\Utils\Enums\OwnershipType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInstitutionRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('institutions', 'name')->ignore($this->institutionId())],
            'type' => ['sometimes', 'required', Rule::enum(InstitutionType::class)],
            'accreditation_status' => ['nullable', Rule::enum(AccreditationStatus::class)],
            'ownership_type' => ['sometimes', 'required', Rule::enum(OwnershipType::class)],
            'founded_year' => ['nullable', 'integer', 'min:800', 'max:'.date('Y')],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'logo_url' => ['nullable', 'url:http,https', 'max:255'],
            'location_id' => ['sometimes', 'required', 'integer', 'exists:locations,id'],
        ];
    }

    private function institutionId(): ?int
    {
        return Institution::findByIdOrSlug($this->route('institution'))?->id;
    }
}
