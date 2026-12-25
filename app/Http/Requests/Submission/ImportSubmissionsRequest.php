<?php

namespace App\Http\Requests\Submission;

use Illuminate\Foundation\Http\FormRequest;

class ImportSubmissionsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:csv', 'mimes:csv,txt', 'max:2048'],
            'accept_licence' => ['accepted'],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'accept_licence' => ['description' => 'Must be true: you agree to publish the data under CC BY 4.0 and have the right to do so.', 'example' => true],
        ];
    }
}
