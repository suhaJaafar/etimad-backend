<?php

namespace App\Http\Modules\Inspections\Actions;

use App\ApplicationStatusEnum;
use App\Http\Modules\Inspections\DTOs\FileInspectionReportData;
use App\Models\Admin;
use App\Models\Application;
use App\Models\Inspection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FileInspectionReportAction
{
    public function __construct(private readonly EnsureCanReportAction $ensureCanReport) {}

    /**
     * File the report of the visit: whether the inspector recommends approving, with an optional note. It needs at least
     * one photo, and can't change afterwards. The application is then inspected, waiting for the officer.
     */
    public function execute(Application $application, Inspection $inspection, Admin $inspector, FileInspectionReportData $data): Inspection
    {
        $this->ensureCanReport->execute($inspection, $inspector);

        if (! $inspection->photos()->exists()) {
            throw ValidationException::withMessages(['photos' => __('Upload the photos of the visit before filing the report.')]);
        }

        try {
            DB::beginTransaction();

            $inspection->update(['recommended' => $data->recommended, 'notes' => $data->notes, 'reported_at' => now()]);
            $application->update(['status' => ApplicationStatusEnum::Inspected->value]);

            DB::commit();

            return $inspection;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
