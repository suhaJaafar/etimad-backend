<?php

namespace App\Notifications;

use App\Models\ApplicationDocument;
use App\Notifications\Concerns\StoredInApp;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Date;

/**
 * A verified document passed its expiry date; the applicant has to upload a valid one.
 */
class DocumentExpired extends Notification
{
    use StoredInApp;

    public function __construct(public ApplicationDocument $document) {}

    protected function title(): string
    {
        return __('A document has expired');
    }

    protected function body(): string
    {
        return __(':document expired on :date. Upload a valid one to keep your application complete.', ['document' => $this->document->documentType->name, 'date' => Date::parse($this->document->expires_on)->toDateString()]);
    }

    /**
     * @return array<string, int|string>
     */
    protected function data(): array
    {
        return ['type' => 'document_expired', 'application_id' => $this->document->application_id, 'document_id' => $this->document->id];
    }
}
