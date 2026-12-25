<?php

namespace App\Http\Requests\Location;

use App\Http\Requests\Shared\BaseQueryRequest;

class LocationQueryRequest extends BaseQueryRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->commonRules();
    }
}
