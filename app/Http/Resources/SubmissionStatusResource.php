<?php

namespace App\Http\Resources;

use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Safe for anyone who has the reference: no email and no submitted data.
 *
 * @mixin Submission
 */
class SubmissionStatusResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'kind' => $this->kind,
            'status' => $this->status,
            'rejection_reason' => $this->rejection_reason,
        ];
    }
}
