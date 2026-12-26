<?php

namespace App\Http\Modules\Documents\Actions;

use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\Http\Modules\Applications\Actions\RefreshApplicationStatusAction;
use App\Http\Modules\Documents\DTOs\VerifyDocumentData;
use App\Models\Admin;
use App\Models\Application;
use App\Models\ApplicationDocument;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class VerifyDocumentAction
{
    public function __construct(private readonly RefreshApplicationStatusAction $refreshStatus) {}

    /**
     * Confirm the document matches what was asked for, with the date it expires on when its type expires. A rejected
     * document can be verified too, when the rejection was a mistake.
     */
    public function execute(Application $application, ApplicationDocument $document, Admin $staff, VerifyDocumentData $data): ApplicationDocument
    {
        if ((int) $application->status === ApplicationStatusEnum::Draft->value) {
            throw new ConflictHttpException(__('This application is not submitted yet, so its documents can\'t be reviewed.'));
        }

        if (ApplicationStatusEnum::from((int) $application->status)->isClosed()) {
            throw new ConflictHttpException(__('This application was rejected, so its documents can\'t change.'));
        }

        if (! DocumentStatusEnum::from((int) $document->status)->canTransitionTo(DocumentStatusEnum::Verified)) {
            throw new ConflictHttpException(__('Only a document waiting for review or rejected can be verified.'));
        }

        try {
            DB::beginTransaction();

            $document->update([
                'status' => DocumentStatusEnum::Verified->value,
                'expires_on' => $document->loadMissing('documentType')->documentType->has_expiry ? $data->expiresOn : null,
                'rejection_reason' => null,
                'rejection_note' => null,
                'reviewed_by_admin_id' => $staff->id,
                'reviewed_at' => now(),
            ]);

            $this->refreshStatus->execute($application);

            DB::commit();

            return $document;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
