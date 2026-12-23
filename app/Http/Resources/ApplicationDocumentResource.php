<?php

namespace App\Http\Resources;

use App\Models\ApplicationDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ApplicationDocument
 */
class ApplicationDocumentResource extends JsonResource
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
            'status' => $this->status,
            'expires_on' => $this->expires_on?->toDateString(),
            'rejection_reason' => $this->rejection_reason,
            'rejection_note' => $this->rejection_note,
            'reviewed_by' => $this->whenLoaded('reviewedBy', fn () => $this->reviewedBy?->only(['id', 'name'])),
            'reviewed_at' => $this->reviewed_at,
            'files' => DocumentFileResource::collection($this->whenLoaded('files')),
            'updated_at' => $this->updated_at,
        ];
    }
}
