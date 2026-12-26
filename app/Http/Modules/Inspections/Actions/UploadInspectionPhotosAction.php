<?php

namespace App\Http\Modules\Inspections\Actions;

use App\Http\Modules\Inspections\DTOs\UploadInspectionPhotosData;
use App\Models\Admin;
use App\Models\Inspection;
use App\Services\DocumentFileService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UploadInspectionPhotosAction
{
    public function __construct(private readonly DocumentFileService $files, private readonly EnsureCanReportAction $ensureCanReport) {}

    /**
     * Add the photos the inspector took on site, after the ones already uploaded, up to the limit of a visit.
     */
    public function execute(Inspection $inspection, Admin $inspector, UploadInspectionPhotosData $data): Inspection
    {
        $this->ensureCanReport->execute($inspection, $inspector);

        if ($inspection->photos()->count() + count($data->photos) > Inspection::maxPhotos()) {
            throw ValidationException::withMessages(['photos' => __('A visit holds at most :max photos. Remove one before adding more.', ['max' => Inspection::maxPhotos()])]);
        }

        try {
            DB::beginTransaction();

            $this->files->storePhotos($inspection, $data->photos);

            DB::commit();

            return $inspection;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
