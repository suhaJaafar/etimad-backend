<?php

namespace App\Http\Resources;

use App\Models\ApplicationDocumentFile;
use App\Services\DocumentFileService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ApplicationDocumentFile
 */
class DocumentFileResource extends JsonResource
{
    /**
     * Transform the resource into an array. url is a signed link that works for DocumentFileService::URL_MINUTES.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => (int) $this->size,
            'url' => app(DocumentFileService::class)->url($this->resource),
            'created_at' => $this->created_at,
        ];
    }
}
