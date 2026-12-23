<?php

namespace App\Domain\Inspections\Queries;

use App\Models\Inspection;
use App\Models\InspectionPhoto;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindInspectionPhoto
{
    /**
     * The inspection's photo with this id, or a 404 response.
     */
    public function handle(Inspection $inspection, string $id): InspectionPhoto
    {
        $photo = $inspection->photos()->find($id);

        if (! $photo) {
            throw new NotFoundHttpException(__('Photo not found.'));
        }

        return $photo;
    }
}
