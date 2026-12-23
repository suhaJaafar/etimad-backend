<?php

namespace App\Domain\Documents\Actions;

use App\Domain\Applications\Actions\RefreshApplicationStatus;
use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Models\Admin;
use App\Models\Application;
use App\Models\ApplicationDocument;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class VerifyDocument
{
    public function __construct(private RefreshApplicationStatus $refreshStatus) {}

    /**
     * Confirm the document matches what was asked for, with the date it expires on when its type expires. A rejected
     * document can be verified too, when the rejection was a mistake.
     */
    public function handle(Application $application, ApplicationDocument $document, Admin $staff, ?string $expiresOn): ApplicationDocument
    {
        if ($application->status === ApplicationStatus::Draft) {
            throw new ConflictHttpException(__('This application is not submitted yet, so its documents can\'t be reviewed.'));
        }

        if ($application->status->isClosed()) {
            throw new ConflictHttpException(__('This application was rejected, so its documents can\'t change.'));
        }

        if (! $document->status->canTransitionTo(DocumentStatus::Verified)) {
            throw new ConflictHttpException(__('Only a document waiting for review or rejected can be verified.'));
        }

        DB::transaction(function () use ($application, $document, $staff, $expiresOn): void {
            $document->update([
                'status' => DocumentStatus::Verified,
                'expires_on' => $document->loadMissing('documentType')->documentType->has_expiry ? $expiresOn : null,
                'rejection_reason' => null,
                'rejection_note' => null,
                'reviewed_by_admin_id' => $staff->id,
                'reviewed_at' => now(),
            ]);

            $this->refreshStatus->handle($application);
        });

        return $document;
    }
}
