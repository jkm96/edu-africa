<?php

namespace App\Http\Requests\Submission;

use App\Http\Requests\Shared\BaseQueryRequest;
use App\Utils\Enums\SubmissionStatus;
use Illuminate\Validation\Rule;

class SubmissionQueryRequest extends BaseQueryRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->commonRules() + [
            'status' => ['nullable', Rule::enum(SubmissionStatus::class)],
            'batch_id' => ['nullable', 'ulid'],
            'flagged' => ['nullable', 'boolean'],
        ];
    }
}
