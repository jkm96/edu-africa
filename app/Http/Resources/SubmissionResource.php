<?php

namespace App\Http\Resources;

use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Everything a moderator needs. Never return this from a public route.
 *
 * @mixin Submission
 */
class SubmissionResource extends JsonResource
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
            'institution_id' => $this->institution_id,
            'data' => $this->payload,
            'source_url' => $this->source_url,
            'submitter_email' => $this->submitter_email ?? $this->user?->email,
            'batch_id' => $this->batch_id,
            'checked' => $this->checked_at !== null,
            'flags' => $this->flags ?? [],
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at,
            'rejection_reason' => $this->rejection_reason,
            'last_error' => $this->last_error,
            'created_at' => $this->created_at,
        ];
    }
}
