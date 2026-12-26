<?php

namespace App\Http\Modules\Inspections\Actions;

use App\Models\Admin;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Services\DocumentFileService;

class RemoveInspectionPhotoAction
{
    public function __construct(private DocumentFileService $files, private EnsureCanReportAction $ensureCanReport) {}

    /**
     * Take off a photo uploaded by mistake, until the report is filed.
     */
    public function execute(Inspection $inspection, Admin $inspector, InspectionPhoto $photo): void
    {
        $this->ensureCanReport->execute($inspection, $inspector);

        $photo->delete();

        $this->files->delete([$photo->path]);
    }
}
