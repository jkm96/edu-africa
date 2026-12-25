<?php

namespace App\Http\Requests\Institution;

use App\Http\Requests\Shared\BaseQueryRequest;
use App\Utils\Enums\InstitutionType;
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
        return $this->commonRules() + [
            'location' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::enum(InstitutionType::class)],
        ];
    }
}
