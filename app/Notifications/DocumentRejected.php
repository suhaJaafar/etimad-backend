<?php

namespace App\Notifications;

use App\Models\ApplicationDocument;
use App\Notifications\Concerns\StoredInApp;
use App\RejectionReasonEnum;
use Illuminate\Notifications\Notification;

/**
 * The staff rejected a document; the applicant has to upload it again.
 */
class DocumentRejected extends Notification
{
    use StoredInApp;

    public function __construct(public ApplicationDocument $document) {}

    protected function title(): string
    {
        return __('A document needs to be uploaded again');
    }

    protected function body(): string
    {
        $body = __(':document was rejected: :reason.', ['document' => $this->document->documentType->name, 'reason' => RejectionReasonEnum::from((int) $this->document->rejection_reason)->label()]);

        return $this->document->rejection_note ? "{$body} {$this->document->rejection_note}" : $body;
    }

    /**
     * @return array<string, int|string>
     */
    protected function data(): array
    {
        return ['type' => 'document_rejected', 'application_id' => $this->document->application_id, 'document_id' => $this->document->id];
    }
}
