<?php

namespace App\Http\Modules\Documents\Actions;

use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\Http\Modules\Applications\Actions\RefreshApplicationStatusAction;
use App\Models\ApplicationDocument;
use App\Notifications\DocumentExpired;
use Illuminate\Support\Facades\DB;

class ExpireDocumentsAction
{
    public function __construct(private RefreshApplicationStatusAction $refreshStatus) {}

    /**
     * Mark the verified documents whose expiry date has passed as expired, tell their applicants to upload valid ones,
     * and work out their applications' status again. A document is valid through its expiry date; those of a rejected
     * application are left alone. Returns how many expired.
     */
    public function execute(): int
    {
        $documents = ApplicationDocument::query()
            ->where('status', DocumentStatusEnum::Verified->value)
            ->whereDate('expires_on', '<', today())
            ->whereHas('documentType', fn ($query) => $query->where('has_expiry', true))
            ->whereHas('application', fn ($query) => $query->where('status', '!=', ApplicationStatusEnum::Rejected->value))
            ->with(['application.user', 'documentType'])
            ->get();

        foreach ($documents as $document) {
            try {
                DB::beginTransaction();

                $document->update(['status' => DocumentStatusEnum::Expired->value]);
                $this->refreshStatus->execute($document->application);
                $document->application->user?->notify(new DocumentExpired($document));

                DB::commit();
            } catch (\Throwable $th) {
                DB::rollBack();
                throw $th;
            }
        }

        return $documents->count();
    }
}
