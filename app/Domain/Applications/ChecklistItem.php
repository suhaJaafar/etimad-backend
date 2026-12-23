<?php

namespace App\Domain\Applications;

use App\Enums\DocumentStatus;
use App\Models\ApplicationDocument;
use App\Models\DocumentType;

/**
 * One line of an application's checklist: a document type, whether the application needs it, and what was uploaded.
 */
final readonly class ChecklistItem
{
    public function __construct(
        public DocumentType $documentType,
        public bool $isRequired,
        public ?ApplicationDocument $document,
    ) {}

    /**
     * A required document is missing until it is uploaded, and again once it is rejected or expired.
     */
    public function isMissing(): bool
    {
        return $this->isRequired && ($this->document === null || $this->document->status->needsNewUpload());
    }

    public function isAwaitingReview(): bool
    {
        return $this->document?->status === DocumentStatus::Pending;
    }
}
