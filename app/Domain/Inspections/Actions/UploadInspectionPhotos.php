<?php

namespace App\Domain\Inspections\Actions;

use App\Models\Admin;
use App\Models\Inspection;
use App\Services\DocumentFileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UploadInspectionPhotos
{
    public function __construct(private DocumentFileService $files, private EnsureCanReport $ensureCanReport) {}

    /**
     * Add the photos the inspector took on site, after the ones already uploaded, up to the limit of a visit.
     *
     * @param  list<UploadedFile>  $uploads
     */
    public function handle(Inspection $inspection, Admin $inspector, array $uploads): Inspection
    {
        $this->ensureCanReport->handle($inspection, $inspector);

        if ($inspection->photos()->count() + count($uploads) > Inspection::maxPhotos()) {
            throw ValidationException::withMessages(['photos' => __('A visit holds at most :max photos. Remove one before adding more.', ['max' => Inspection::maxPhotos()])]);
        }

        DB::transaction(fn () => $this->files->storePhotos($inspection, $uploads));

        return $inspection;
    }
}
