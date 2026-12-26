<?php

namespace App\Http\Resources;

use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\Http\Modules\Applications\Shared\ChecklistItem;
use App\LateReasonEnum;
use App\Models\Admin;
use App\Models\Application;
use App\Models\DocumentType;
use App\ProblemEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;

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
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'notes' => $this->notes,
            'user' => $this->whenLoaded('user', fn () => $this->user?->only(['id', 'name', 'email', 'phone'])),
            'created_by' => $this->whenLoaded('createdBy', fn () => $this->createdBy?->only(['id', 'name'])),
            'missing_documents' => $this->when($checklist !== null, fn () => $checklist->missing()->map(fn (DocumentType $type) => $type->only(['id', 'name']))),
            'pending_documents_count' => $this->whenLoaded('documents', fn () => $this->documents->filter(fn ($document) => (int) $document->status === DocumentStatusEnum::Pending->value)->count()),
            'documents' => $this->when($checklist !== null, fn () => $checklist->items()->map(fn (ChecklistItem $item) => [
                'document_type' => $item->documentType->only(['id', 'name', 'description', 'has_expiry']),
                'is_required' => $item->isRequired,
                'document' => $item->document ? new ApplicationDocumentResource($item->document) : null,
            ])),
            'inspection' => $this->whenLoaded('inspection', fn () => $this->inspection ? new InspectionResource($this->inspection) : null),
            'decision' => $this->decided_at ? [
                'approved' => (int) $this->status === ApplicationStatusEnum::Approved->value,
                'note' => $this->decision_note,
                'decided_at' => Date::parse($this->decided_at),
                'decided_by' => $this->whenLoaded('decidedBy', fn () => $this->decidedBy?->only(['id', 'name'])),
            ] : null,
            'late' => $this->when($flagged, fn () => array_map(fn (LateReasonEnum $reason) => $reason->value, $this->lateReasons())),
            'problems' => $this->when($flagged, fn () => array_map(fn (ProblemEnum $problem) => $problem->value, $this->problems())),
            'status_changed_at' => $this->status_changed_at ? Date::parse($this->status_changed_at) : null,
            'submitted_at' => $this->submitted_at ? Date::parse($this->submitted_at) : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
