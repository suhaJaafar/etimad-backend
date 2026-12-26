<?php

namespace App\Http\Resources;

use App\Models\DocumentType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DocumentType
 */
class DocumentTypeResource extends JsonResource
{
    /**
     * Transform the resource into an array. applies_to is 1 for companies, 2 for offices, null for both.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'applies_to' => $this->applies_to !== null ? (int) $this->applies_to : null,
            'is_required' => (bool) $this->is_required,
            'has_expiry' => (bool) $this->has_expiry,
            'sort_order' => (int) $this->sort_order,
            'is_active' => (bool) $this->is_active,
            'documents_count' => $this->whenCounted('documents'),
        ];
    }
}
