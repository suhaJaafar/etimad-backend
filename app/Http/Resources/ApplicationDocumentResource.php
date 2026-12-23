<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\ApplicationDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ApplicationDocument
 */
class ApplicationDocumentResource extends JsonResource
{
    /**
     * Transform the resource into an array. analysis is the automatic check of the files: the applicant sees whether it
     * is done and the verdict; the staff also see what the model read, the expiry date it suggests, and whether the
     * names on it are the applicant's.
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
            'analysis' => $this->analysis_status ? [
                'status' => $this->analysis_status,
                'verdict' => $this->analysis_verdict,
                'message' => $this->analysis_verdict?->message(),
                $this->mergeWhen($request->user() instanceof Admin && $this->analysis !== null, fn () => [
                    'is_readable' => $this->analysis['is_readable'],
                    'is_requested_document' => $this->analysis['is_requested_document'],
                    'document_kind' => $this->analysis['document_kind'],
                    'suggested_expires_on' => $this->analysis['expires_on'],
                    'name_matches' => $this->analysis['name_matches'],
                    'person_names' => $this->analysis['person_names'],
                    'organization_names' => $this->analysis['organization_names'],
                    'fields' => $this->analysis['fields'],
                    'confidence' => $this->analysis['confidence'],
                    'note' => $this->analysis['note'],
                    'model' => $this->analysis['model'],
                ]),
                'analyzed_at' => $this->analyzed_at,
            ] : null,
            'updated_at' => $this->updated_at,
        ];
    }
}
