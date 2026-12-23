<?php

namespace App\Domain\Inspections\Actions;

use App\Models\Admin;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Services\DocumentFileService;

class RemoveInspectionPhoto
{
    public function __construct(private DocumentFileService $files, private EnsureCanReport $ensureCanReport) {}

    /**
     * Take off a photo uploaded by mistake, until the report is filed.
     */
    public function handle(Inspection $inspection, Admin $inspector, InspectionPhoto $photo): void
    {
        $this->ensureCanReport->handle($inspection, $inspector);

        $photo->delete();

        $this->files->delete([$photo->path]);
    }
}
