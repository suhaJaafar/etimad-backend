<?php

namespace App\Http\Modules\Documents\Actions;

use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\Http\Modules\Applications\Actions\RefreshApplicationStatusAction;
use App\Http\Modules\Documents\DTOs\RejectDocumentData;
use App\Models\Admin;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Notifications\DocumentRejected;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class RejectDocumentAction
{
    public function __construct(private readonly RefreshApplicationStatusAction $refreshStatus) {}

    /**
     * Reject the document with the reason, and tell the applicant to upload it again. A verified document can be
     * rejected too, when the verification was a mistake.
     */
    public function execute(Application $application, ApplicationDocument $document, Admin $staff, RejectDocumentData $data): ApplicationDocument
    {
        if ((int) $application->status === ApplicationStatusEnum::Draft->value) {
            throw new ConflictHttpException(__('This application is not submitted yet, so its documents can\'t be reviewed.'));
        }

        if (ApplicationStatusEnum::from((int) $application->status)->isClosed()) {
            throw new ConflictHttpException(__('This application was rejected, so its documents can\'t change.'));
        }

        if (! DocumentStatusEnum::from((int) $document->status)->canTransitionTo(DocumentStatusEnum::Rejected)) {
            throw new ConflictHttpException(__('Only a document waiting for review or verified can be rejected.'));
        }

        try {
            DB::beginTransaction();

            $document->update([
                'status' => DocumentStatusEnum::Rejected->value,
                'expires_on' => null,
                'rejection_reason' => $data->reason->value,
                'rejection_note' => $data->note,
                'reviewed_by_admin_id' => $staff->id,
                'reviewed_at' => now(),
            ]);

            $this->refreshStatus->execute($application);

            $application->loadMissing('user')->user?->notify(new DocumentRejected($document->loadMissing('documentType')));

            DB::commit();

            return $document;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
