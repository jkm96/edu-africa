<?php

namespace App\Http\Requests\Institution;

use App\Models\Institution;
use App\Utils\Rules\InstitutionRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
        return InstitutionRules::fields(partial: true, ignoreId: $this->institutionId()) + [
            'location_id' => ['sometimes', 'required', 'integer', 'exists:locations,id'],
        ];
    }

    private function institutionId(): ?int
    {
        return Institution::findByIdOrSlug($this->route('institution'))?->id;
    }
}
