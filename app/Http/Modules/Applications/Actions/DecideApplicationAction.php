<?php

namespace App\Http\Modules\Applications\Actions;

use App\ApplicationStatusEnum;
use App\Http\Modules\Applications\DTOs\DecideApplicationData;
use App\Models\Admin;
use App\Models\Application;
use App\Notifications\ApplicationApproved;
use App\Notifications\ApplicationRejected;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DecideApplicationAction
{
    /**
     * The approver's final word on an application waiting for it: approved to join the network, or rejected with the
     * reason, which the applicant reads. Approving needs every required document still verified.
     */
    public function execute(Application $application, Admin $approver, DecideApplicationData $data): Application
    {
        if ((int) $application->status !== ApplicationStatusEnum::AwaitingDecision->value) {
            throw new ConflictHttpException(__('Only an application waiting for the decision can be approved or rejected.'));
        }

        if ($data->approved && ! $application->load('documents')->checklist()->isComplete()) {
            throw new ConflictHttpException(__('A required document is not verified any more, so the application can\'t be approved yet.'));
        }

        try {
            DB::beginTransaction();

            $application->update([
                'status' => $data->approved ? ApplicationStatusEnum::Approved->value : ApplicationStatusEnum::Rejected->value,
                'decided_by_admin_id' => $approver->id,
                'decided_at' => now(),
                'decision_note' => $data->note,
            ]);

            $application->loadMissing('user')->user?->notify($data->approved ? new ApplicationApproved($application) : new ApplicationRejected($application));

            DB::commit();

            return $application;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
