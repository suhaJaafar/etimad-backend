<?php

namespace App\Domain\Documents\Actions;

use App\Domain\Applications\Actions\RefreshApplicationStatus;
use App\Enums\DocumentStatus;
use App\Models\ApplicationDocument;
use App\Notifications\DocumentExpired;
use Illuminate\Support\Facades\DB;

class ExpireDocuments
{
    public function __construct(private RefreshApplicationStatus $refreshStatus) {}

    /**
     * Mark the verified documents whose expiry date has passed as expired, tell their applicants to upload valid ones,
     * and work out their applications' status again. A document is valid through its expiry date. Returns how many expired.
     */
    public function handle(): int
    {
        $documents = ApplicationDocument::query()
            ->where('status', DocumentStatus::Verified)
            ->whereDate('expires_on', '<', today())
            ->whereHas('documentType', fn ($query) => $query->where('has_expiry', true))
            ->with(['application.user', 'documentType'])
            ->get();

        foreach ($documents as $document) {
            DB::transaction(function () use ($document): void {
                $document->update(['status' => DocumentStatus::Expired]);

                $this->refreshStatus->handle($document->application);

                $document->application->user?->notify(new DocumentExpired($document));
            });
        }

        return $documents->count();
    }
}
