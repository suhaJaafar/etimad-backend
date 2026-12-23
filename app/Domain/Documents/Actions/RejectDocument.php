<?php

namespace App\Domain\Documents\Actions;

use App\Domain\Applications\Actions\RefreshApplicationStatus;
use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\RejectionReason;
use App\Models\Admin;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Notifications\DocumentRejected;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class RejectDocument
{
    public function __construct(private RefreshApplicationStatus $refreshStatus) {}

    /**
     * Reject the document with the reason, and tell the applicant to upload it again. A verified document can be
     * rejected too, when the verification was a mistake.
     */
    public function handle(Application $application, ApplicationDocument $document, Admin $staff, RejectionReason $reason, ?string $note): ApplicationDocument
    {
        if ($application->status === ApplicationStatus::Draft) {
            throw new ConflictHttpException(__('This application is not submitted yet, so its documents can\'t be reviewed.'));
        }

        if ($application->status->isClosed()) {
            throw new ConflictHttpException(__('This application was rejected, so its documents can\'t change.'));
        }

        if (! $document->status->canTransitionTo(DocumentStatus::Rejected)) {
            throw new ConflictHttpException(__('Only a document waiting for review or verified can be rejected.'));
        }

        DB::transaction(function () use ($application, $document, $staff, $reason, $note): void {
            $document->update([
                'status' => DocumentStatus::Rejected,
                'expires_on' => null,
                'rejection_reason' => $reason,
                'rejection_note' => $note,
                'reviewed_by_admin_id' => $staff->id,
                'reviewed_at' => now(),
            ]);

            $this->refreshStatus->handle($application);

            $application->loadMissing('user')->user?->notify(new DocumentRejected($document->loadMissing('documentType')));
        });

        return $document;
    }
}
