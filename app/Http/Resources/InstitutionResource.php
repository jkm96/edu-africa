<?php

namespace App\Http\Resources;

use App\Models\Institution;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Institution
 */
class InstitutionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type,
            'accreditation_status' => $this->accreditation_status,
            'accreditation_body' => $this->accreditation_body,
            'accreditation_expires_on' => $this->accreditation_expires_on,
            'ownership_type' => $this->ownership_type,
            'founded_year' => $this->founded_year,
            'website_url' => $this->website_url,
            'email' => $this->email,
            'phone' => $this->phone,
            'logo_url' => $this->logo_url,
            'location_id' => $this->location_id,
            'source_url' => $this->source_url,
            'last_verified_on' => $this->last_verified_on,
            'updated_at' => $this->updated_at,
            'location' => new LocationResource($this->whenLoaded('location')),
            'programs' => ProgramResource::collection($this->whenLoaded('programs')),
            'contacts' => ContactResource::collection($this->whenLoaded('contacts')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
        ];
    }
}
