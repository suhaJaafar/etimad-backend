<?php

namespace App\Models;

use App\Enums\AnalysisStatus;
use App\Enums\AnalysisVerdict;
use App\Enums\DocumentStatus;
use App\Enums\RejectionReason;
use App\Models\Concerns\Auditable;
use Database\Factories\ApplicationDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One document of an application, such as its lease contract, made of one or more files, with the staff's review and
 * the automatic check of its files (App\Domain\Documents\Actions\AnalyzeDocument).
 */
#[Fillable(['document_type_id', 'status', 'expires_on', 'rejection_reason', 'rejection_note', 'reviewed_by_admin_id', 'reviewed_at', 'analysis_status', 'analysis_verdict', 'analysis', 'analyzed_at'])]
class ApplicationDocument extends Model
{
    /** @use HasFactory<ApplicationDocumentFactory> */
    use Auditable, HasFactory;

    /**
     * Most documents are made of a few pages or sides; this keeps a document from turning into a photo album.
     */
    public const MAX_FILES = 10;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'expires_on' => 'date',
            'rejection_reason' => RejectionReason::class,
            'reviewed_at' => 'datetime',
            'analysis_status' => AnalysisStatus::class,
            'analysis_verdict' => AnalysisVerdict::class,
            'analysis' => 'array',
            'analyzed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    /**
     * @return HasMany<ApplicationDocumentFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(ApplicationDocumentFile::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The staff member who verified or rejected it.
     *
     * @return BelongsTo<Admin, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by_admin_id');
    }
}
