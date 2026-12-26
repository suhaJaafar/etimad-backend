<?php

namespace App\Http\Modules\Inspections\Actions;

use App\ApplicationStatusEnum;
use App\Http\Modules\Inspections\DTOs\ScheduleInspectionData;
use App\Models\Admin;
use App\Models\Application;
use App\Models\Inspection;
use App\Notifications\InspectionScheduled;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ScheduleInspectionAction
{
    /**
     * Set the site inspection of a complete application: the day and time, and the inspector who goes. The application
     * then waits for the inspection, and its applicant is told when to expect the visit.
     */
    public function execute(Application $application, ScheduleInspectionData $data, Admin $staff): Inspection
    {
        if ((int) $application->status !== ApplicationStatusEnum::Complete->value) {
            throw new ConflictHttpException(__('Only a complete application can be scheduled for an inspection.'));
        }

        $inspector = Admin::query()->findOrFail($data->inspectorId);

        try {
            DB::beginTransaction();

            $inspection = $application->inspection()->create([
                'inspector_admin_id' => $inspector->id,
                'scheduled_by_admin_id' => $staff->id,
                'scheduled_at' => $data->scheduledAt->toDateTimeString(),
            ]);

            $application->update(['status' => ApplicationStatusEnum::AwaitingInspection->value]);
            $application->loadMissing('user')->user?->notify(new InspectionScheduled($application, $inspection));

            DB::commit();

            return $inspection;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
