<?php

namespace App\Http\Resources;

use App\Domain\Applications\ChecklistItem;
use App\Enums\DocumentStatus;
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
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $checklist = $this->relationLoaded('documents') ? $this->checklist() : null;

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
            'submitted_at' => $this->submitted_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
