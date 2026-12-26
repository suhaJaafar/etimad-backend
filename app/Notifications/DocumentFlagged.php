<?php

namespace App\Notifications;

use App\AnalysisVerdictEnum;
use App\Models\ApplicationDocument;
use App\Notifications\Concerns\StoredInApp;
use Illuminate\Notifications\Notification;

/**
 * The automatic check of an upload found it unclear, not the requested document, or expired, so the applicant can fix
 * it before the staff get to it.
 */
class DocumentFlagged extends Notification
{
    use StoredInApp;

    public function __construct(public ApplicationDocument $document) {}

    protected function title(): string
    {
        return __('Check your upload of :document', ['document' => $this->document->documentType->name]);
    }

    protected function body(): string
    {
        return AnalysisVerdictEnum::from((int) $this->document->analysis_verdict)->message();
    }

    /**
     * @return array<string, int|string>
     */
    protected function data(): array
    {
        return [
            'type' => 'document_flagged',
            'application_id' => $this->document->application_id,
            'document_id' => $this->document->id,
            'verdict' => (int) $this->document->analysis_verdict,
        ];
    }
}
