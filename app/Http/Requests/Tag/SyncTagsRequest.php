<?php

namespace App\Http\Requests\Tag;

use Illuminate\Foundation\Http\FormRequest;

class SyncTagsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tags' => ['present', 'array', 'max:30'],
            'tags.*' => ['required', 'string', 'distinct', 'exists:tags,slug'],
        ];
    }

    public function bodyParameters(): array
    {
        return ['tags' => ['description' => 'Slugs of all tags the institution should have. Others are removed.']];
    }
}
