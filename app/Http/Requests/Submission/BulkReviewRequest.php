<?php

namespace App\Http\Requests\Submission;

use Illuminate\Foundation\Http\FormRequest;

class BulkReviewRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'in:approve,reject'],
            'references' => ['required_without:batch_id', 'prohibits:batch_id', 'array', 'min:1', 'max:100'],
            'references.*' => ['required', 'ulid', 'distinct'],
            'batch_id' => ['required_without:references', 'ulid'],
            'reason' => ['required_if:action,reject', 'nullable', 'string', 'max:500'],
            'include_flagged' => ['sometimes', 'boolean', 'prohibits:batch_id'],
            'dry_run' => ['sometimes', 'boolean'],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'references' => ['description' => 'Up to 100 submission references. Use this or batch_id.'],
            'batch_id' => ['description' => 'Review a whole import in the background. Flagged submissions are left out when approving.'],
            'reason' => ['description' => 'Shown to the submitter. Required when rejecting.'],
            'include_flagged' => ['description' => 'Also approve flagged submissions. Only with references.'],
            'dry_run' => ['description' => 'Show what would happen without changing anything.'],
        ];
    }
}
