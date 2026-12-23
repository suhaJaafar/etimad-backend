<?php

namespace App\Notifications;

use App\Models\Application;
use App\Models\DocumentType;
use App\Notifications\Concerns\StoredInApp;
use Illuminate\Notifications\Notification;

/**
 * The staff started asking for a document the applicant's submitted application doesn't hold.
 */
class DocumentRequired extends Notification
{
    use StoredInApp;

    public function __construct(public Application $application, public DocumentType $documentType) {}

    protected function title(): string
    {
        return __('A new document is required');
    }

    protected function body(): string
    {
        return __('Your application now needs :document. Upload it to complete your application.', ['document' => $this->documentType->name]);
    }

    /**
     * @return array<string, int|string>
     */
    protected function data(): array
    {
        return ['type' => 'document_required', 'application_id' => $this->application->id, 'document_type_id' => $this->documentType->id];
    }
}
