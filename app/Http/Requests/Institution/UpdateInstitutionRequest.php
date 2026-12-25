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
            'source_url' => ['nullable', 'url:http,https', 'max:255'],
            'last_verified_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    private function institutionId(): ?int
    {
        // The documentation generator reads the rules without a route.
        $key = $this->route('institution');

        return $key === null ? null : Institution::findByIdOrSlug($key)?->id;
    }
}
