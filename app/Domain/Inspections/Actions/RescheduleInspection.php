<?php

namespace App\Domain\Inspections\Actions;

use App\Models\Application;
use App\Models\Inspection;
use App\Notifications\InspectionScheduled;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class RescheduleInspection
{
    /**
     * Move the visit to another time or give it to another inspector, until the report is filed. The applicant is told
     * when the time changes.
     */
    public function handle(Application $application, Inspection $inspection, ?int $inspectorId, ?CarbonInterface $scheduledAt): Inspection
    {
        if ($inspection->isReported()) {
            throw new ConflictHttpException(__('The inspection report was filed, so the visit can\'t change.'));
        }

        DB::transaction(function () use ($application, $inspection, $inspectorId, $scheduledAt): void {
            $inspection->fill(array_filter(['inspector_admin_id' => $inspectorId, 'scheduled_at' => $scheduledAt]))->save();

            if ($inspection->wasChanged('scheduled_at')) {
                $application->loadMissing('user')->user?->notify(new InspectionScheduled($application, $inspection));
            }
        });

        return $inspection;
    }
}
