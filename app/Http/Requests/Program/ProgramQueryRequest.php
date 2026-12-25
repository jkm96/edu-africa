<?php

namespace App\Http\Requests\Program;

use App\Http\Requests\Shared\BaseQueryRequest;
use App\Utils\Enums\ProgramLevel;
use App\Utils\Enums\ProgramMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ProgramQueryRequest extends BaseQueryRequest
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
        return $this->commonRules(['name', 'tuition_fee', 'created_at', 'updated_at'], ['institution']) + [
            'institution' => ['nullable', 'string', 'max:255'],
            'level' => ['nullable', Rule::enum(ProgramLevel::class)],
            'mode' => ['nullable', Rule::enum(ProgramMode::class)],
        ];
    }
}
