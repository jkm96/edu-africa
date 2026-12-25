<?php

namespace App\Http\Requests\Program;

use App\Utils\Enums\ProgramLevel;
use App\Utils\Enums\ProgramMode;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertProgramRequest extends FormRequest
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
        // PATCH may send only the fields that change.
        $required = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'institution_id' => [...$required, function (string $attribute, mixed $value, Closure $fail) {
                if (! is_int($value) && ! is_string($value)) {
                    $fail('The institution must be an ID or a slug.');
                }
            }],
            'name' => [...$required, 'string', 'max:255'],
            'level' => [...$required, Rule::enum(ProgramLevel::class)],
            'mode' => ['nullable', Rule::enum(ProgramMode::class)],
            'duration' => ['nullable', 'string', 'max:50'],
            'faculty_or_school' => ['nullable', 'string', 'max:255'],
            'entry_requirements' => ['nullable', 'string', 'max:5000'],
            'tuition_fee' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'currency' => ['nullable', 'string', 'max:10'],
            'language_of_instruction' => ['nullable', 'string', 'max:100'],
        ];
    }
}
