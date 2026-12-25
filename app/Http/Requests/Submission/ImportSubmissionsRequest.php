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
}
