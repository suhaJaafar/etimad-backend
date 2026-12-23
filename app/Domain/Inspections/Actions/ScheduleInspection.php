<?php

namespace App\Domain\Inspections\Actions;

use App\Enums\ApplicationStatus;
use App\Models\Admin;
use App\Models\Application;
use App\Models\Inspection;
use App\Notifications\InspectionScheduled;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ScheduleInspection
{
    /**
     * Set the site inspection of a complete application: the day and time, and the inspector who goes. The application
     * then waits for the inspection, and its applicant is told when to expect the visit.
     */
    public function handle(Application $application, Admin $inspector, CarbonInterface $scheduledAt, Admin $staff): Inspection
    {
        if ($application->status !== ApplicationStatus::Complete) {
            throw new ConflictHttpException(__('Only a complete application can be scheduled for an inspection.'));
        }

        return DB::transaction(function () use ($application, $inspector, $scheduledAt, $staff): Inspection {
            $inspection = $application->inspection()->create([
                'inspector_admin_id' => $inspector->id,
                'scheduled_by_admin_id' => $staff->id,
                'scheduled_at' => $scheduledAt,
            ]);

            $application->update(['status' => ApplicationStatus::AwaitingInspection]);
            $application->loadMissing('user')->user?->notify(new InspectionScheduled($application, $inspection));

            return $inspection;
        });
    }
}
