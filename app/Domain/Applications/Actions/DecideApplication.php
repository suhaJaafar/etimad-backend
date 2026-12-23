<?php

namespace App\Domain\Applications\Actions;

use App\Enums\ApplicationStatus;
use App\Models\Admin;
use App\Models\Application;
use App\Notifications\ApplicationApproved;
use App\Notifications\ApplicationRejected;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DecideApplication
{
    /**
     * The approver's final word on an application waiting for it: approved to join the network, or rejected with the
     * reason, which the applicant reads. Approving needs every required document still verified.
     */
    public function handle(Application $application, Admin $approver, bool $approved, ?string $note): Application
    {
        if ($application->status !== ApplicationStatus::AwaitingDecision) {
            throw new ConflictHttpException(__('Only an application waiting for the decision can be approved or rejected.'));
        }

        if ($approved && ! $application->load('documents')->checklist()->isComplete()) {
            throw new ConflictHttpException(__('A required document is not verified any more, so the application can\'t be approved yet.'));
        }

        DB::transaction(function () use ($application, $approver, $approved, $note): void {
            $application->update([
                'status' => $approved ? ApplicationStatus::Approved : ApplicationStatus::Rejected,
                'decided_by_admin_id' => $approver->id,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);

            $application->loadMissing('user')->user?->notify($approved ? new ApplicationApproved($application) : new ApplicationRejected($application));
        });

        return $application;
    }
}
