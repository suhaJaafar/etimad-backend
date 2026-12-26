<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\Inspection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;

/**
 * @mixin Inspection
 */
class InspectionResource extends JsonResource
{
    /**
     * Transform the resource into an array. The applicant sees only when the visit is and whether it took place; the
     * inspector, the photos, the notes and the recommendation stay with the staff.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'scheduled_at' => Date::parse($this->scheduled_at),
            'is_reported' => $this->isReported(),
            'reported_at' => $this->reported_at ? Date::parse($this->reported_at) : null,
            $this->mergeWhen($request->user() instanceof Admin, fn () => [
                'application' => $this->whenLoaded('application', fn () => [
                    ...$this->application->only(['id', 'type', 'status', 'name', 'owner_name', 'phone', 'address', 'landmark', 'latitude', 'longitude']),
                    'governorate' => $this->application->relationLoaded('governorate') ? $this->application->governorate?->only(['id', 'iso_code', 'name_ar', 'name_en']) : null,
                ]),
                'inspector' => $this->whenLoaded('inspector', fn () => $this->inspector?->only(['id', 'name'])),
                'scheduled_by' => $this->whenLoaded('scheduledBy', fn () => $this->scheduledBy?->only(['id', 'name'])),
                'recommended' => $this->recommended === null ? null : (bool) $this->recommended,
                'notes' => $this->notes,
                'max_photos' => Inspection::maxPhotos(),
                'photos_count' => $this->whenCounted('photos'),
                'photos' => InspectionPhotoResource::collection($this->whenLoaded('photos')),
            ]),
            'updated_at' => $this->updated_at,
        ];
    }
}
