<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One uploaded file of a document: a page, or a side of a card. Kept on the private disk (App\Services\DocumentFileService).
 */
#[Fillable(['path', 'original_name', 'mime_type', 'size', 'sort_order'])]
class ApplicationDocumentFile extends Model
{
    use Auditable, HasFactory;

    public function document()
    {
        return $this->belongsTo(ApplicationDocument::class, 'application_document_id');
    }
}
