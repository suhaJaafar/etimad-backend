<?php

namespace App\Http\Modules\Inspections\Actions;

use App\Http\Modules\Inspections\DTOs\RescheduleInspectionData;
use App\Models\Application;
use App\Models\Inspection;
use App\Notifications\InspectionScheduled;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class RescheduleInspectionAction
{
    /**
     * Move the visit to another time or give it to another inspector, until the report is filed. The applicant is told
     * when the time changes.
     */
    public function execute(Application $application, Inspection $inspection, RescheduleInspectionData $data): Inspection
    {
        if ($inspection->isReported()) {
            throw new ConflictHttpException(__('The inspection report was filed, so the visit can\'t change.'));
        }

        try {
            DB::beginTransaction();

            $inspection->fill(array_filter([
                'inspector_admin_id' => $data->inspectorId,
                'scheduled_at' => $data->scheduledAt?->toDateTimeString(),
            ]))->save();

            if ($inspection->wasChanged('scheduled_at')) {
                $application->loadMissing('user')->user?->notify(new InspectionScheduled($application, $inspection));
            }

            DB::commit();

            return $inspection;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
