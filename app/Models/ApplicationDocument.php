<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One document of an application, such as its lease contract, made of one or more files, with the staff's review and
 * the automatic check of its files (App\Http\Modules\Documents\Actions\AnalyzeDocumentAction), kept as JSON in analysis.
 */
#[Fillable(['document_type_id', 'status', 'expires_on', 'rejection_reason', 'rejection_note', 'reviewed_by_admin_id', 'reviewed_at', 'analysis_status', 'analysis_verdict', 'analysis', 'analyzed_at'])]
class ApplicationDocument extends Model
{
    use Auditable, HasFactory;

    /**
     * Most documents are made of a few pages or sides; this keeps a document from turning into a photo album.
     */
    public const MAX_FILES = 10;

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function documentType()
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function files()
    {
        return $this->hasMany(ApplicationDocumentFile::class)->orderBy('sort_order')->orderBy('id');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(Admin::class, 'reviewed_by_admin_id');
    }

    /**
     * What the automatic check read, decoded from the JSON column; null until a check is done.
     */
    public function analysisData()
    {
        return is_string($this->analysis) ? json_decode($this->analysis, true) : $this->analysis;
    }

    public function scopeStatus($query, $status = null)
    {
        if ($status === null || $status === '') {
            return $query;
        }

        return $query->where('status', (int) $status);
    }
}
