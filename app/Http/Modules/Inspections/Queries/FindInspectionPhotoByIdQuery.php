<?php

namespace App\Http\Modules\Inspections\Queries;

use App\Models\Inspection;
use App\Models\InspectionPhoto;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindInspectionPhotoByIdQuery
{
    /**
     * The inspection's photo with this id, or a 404 response.
     */
    public function execute(Inspection $inspection, string $id): InspectionPhoto
    {
        $photo = $inspection->photos()->find($id);

        if (! $photo) {
            throw new NotFoundHttpException(__('Photo not found.'));
        }

        return $photo;
    }
}
