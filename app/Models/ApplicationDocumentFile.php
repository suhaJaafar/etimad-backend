<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\ApplicationDocumentFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One uploaded file of a document: a page, or a side of a card. Kept on the private disk (App\Services\DocumentFileService).
 */
#[Fillable(['path', 'original_name', 'mime_type', 'size', 'sort_order'])]
class ApplicationDocumentFile extends Model
{
    /** @use HasFactory<ApplicationDocumentFileFactory> */
    use Auditable, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ApplicationDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(ApplicationDocument::class, 'application_document_id');
    }
}
