<?php

namespace App\Http\Resources;

use App\AnalysisVerdictEnum;
use App\Models\Admin;
use App\Models\ApplicationDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;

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
        $analysis = $this->analysisData();

        return [
            'id' => $this->id,
            'status' => $this->status,
            'expires_on' => $this->expires_on ? Date::parse($this->expires_on)->toDateString() : null,
            'rejection_reason' => $this->rejection_reason,
            'rejection_note' => $this->rejection_note,
            'reviewed_by' => $this->whenLoaded('reviewedBy', fn () => $this->reviewedBy?->only(['id', 'name'])),
            'reviewed_at' => $this->reviewed_at ? Date::parse($this->reviewed_at) : null,
            'files' => DocumentFileResource::collection($this->whenLoaded('files')),
            'analysis' => $this->analysis_status ? [
                'status' => $this->analysis_status,
                'verdict' => $this->analysis_verdict,
                'message' => $this->analysis_verdict !== null ? AnalysisVerdictEnum::from((int) $this->analysis_verdict)->message() : null,
                $this->mergeWhen($request->user() instanceof Admin && $analysis !== null, fn () => [
                    'is_readable' => $analysis['is_readable'],
                    'is_requested_document' => $analysis['is_requested_document'],
                    'document_kind' => $analysis['document_kind'],
                    'suggested_expires_on' => $analysis['expires_on'],
                    'name_matches' => $analysis['name_matches'],
                    'person_names' => $analysis['person_names'],
                    'organization_names' => $analysis['organization_names'],
                    'fields' => $analysis['fields'],
                    'confidence' => $analysis['confidence'],
                    'note' => $analysis['note'],
                    'model' => $analysis['model'],
                ]),
                'analyzed_at' => $this->analyzed_at ? Date::parse($this->analyzed_at) : null,
            ] : null,
            'updated_at' => $this->updated_at,
        ];
    }
}
