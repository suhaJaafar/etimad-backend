<?php

namespace App\Domain\Inspections\Actions;

use App\Enums\ApplicationStatus;
use App\Models\Admin;
use App\Models\Application;
use App\Models\Inspection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FileInspectionReport
{
    public function __construct(private EnsureCanReport $ensureCanReport) {}

    /**
     * File the report of the visit: whether the inspector recommends approving, with an optional note. It needs at least
     * one photo, and can't change afterwards. The application is then inspected, waiting for the officer.
     */
    public function handle(Application $application, Inspection $inspection, Admin $inspector, bool $recommended, ?string $notes): Inspection
    {
        $this->ensureCanReport->handle($inspection, $inspector);

        if (! $inspection->photos()->exists()) {
            throw ValidationException::withMessages(['photos' => __('Upload the photos of the visit before filing the report.')]);
        }

        DB::transaction(function () use ($application, $inspection, $recommended, $notes): void {
            $inspection->update(['recommended' => $recommended, 'notes' => $notes, 'reported_at' => now()]);
            $application->update(['status' => ApplicationStatus::Inspected]);
        });

        return $inspection;
    }
}
