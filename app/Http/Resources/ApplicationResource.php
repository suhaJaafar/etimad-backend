<?php

namespace App\Http\Resources;

use App\Domain\Applications\ChecklistItem;
use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\LateReason;
use App\Enums\Problem;
use App\Models\Admin;
use App\Models\Application;
use App\Models\DocumentType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Application
 */
class ApplicationResource extends JsonResource
{
    /**
     * Transform the resource into an array. With the documents loaded it carries the checklist: a line per document the
     * application is asked for (and any other it holds), with what was uploaded, plus the required ones still missing.
     * The staff also see why it is late and what is wrong with it, which need the documents and inspection loaded.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $checklist = $this->relationLoaded('documents') ? $this->checklist() : null;
        $flagged = $request->user() instanceof Admin && $this->relationLoaded('documents') && $this->relationLoaded('inspection');

        return [
            'id' => $this->id,
            'type' => $this->type,
            'status' => $this->status,
            'source' => $this->source,
            'name' => $this->name,
            'owner_name' => $this->owner_name,
            'phone' => $this->phone,
            'governorate' => $this->whenLoaded('governorate', fn () => $this->governorate?->only(['id', 'iso_code', 'name_ar', 'name_en'])),
            'address' => $this->address,
            'landmark' => $this->landmark,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'notes' => $this->notes,
            'user' => $this->whenLoaded('user', fn () => $this->user?->only(['id', 'name', 'email', 'phone'])),
            'created_by' => $this->whenLoaded('createdBy', fn () => $this->createdBy?->only(['id', 'name'])),
            'missing_documents' => $this->when($checklist !== null, fn () => $checklist->missing()->map(fn (DocumentType $type) => $type->only(['id', 'name']))),
            'pending_documents_count' => $this->whenLoaded('documents', fn () => $this->documents->where('status', DocumentStatus::Pending)->count()),
            'documents' => $this->when($checklist !== null, fn () => $checklist->items()->map(fn (ChecklistItem $item) => [
                'document_type' => $item->documentType->only(['id', 'name', 'description', 'has_expiry']),
                'is_required' => $item->isRequired,
                'document' => $item->document ? new ApplicationDocumentResource($item->document) : null,
            ])),
            'inspection' => $this->whenLoaded('inspection', fn () => $this->inspection ? new InspectionResource($this->inspection) : null),
            'decision' => $this->decided_at ? [
                'approved' => $this->status === ApplicationStatus::Approved,
                'note' => $this->decision_note,
                'decided_at' => $this->decided_at,
                'decided_by' => $this->whenLoaded('decidedBy', fn () => $this->decidedBy?->only(['id', 'name'])),
            ] : null,
            'late' => $this->when($flagged, fn () => array_map(fn (LateReason $reason) => $reason->value, $this->lateReasons())),
            'problems' => $this->when($flagged, fn () => array_map(fn (Problem $problem) => $problem->value, $this->problems())),
            'status_changed_at' => $this->status_changed_at,
            'submitted_at' => $this->submitted_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
