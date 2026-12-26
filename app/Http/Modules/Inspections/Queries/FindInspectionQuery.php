<?php

namespace App\Http\Modules\Inspections\Queries;

use App\Models\Application;
use App\Models\Inspection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindInspectionQuery
{
    /**
     * The application's inspection, or a 404 response until one is scheduled.
     */
    public function execute(Application $application): Inspection
    {
        $inspection = $application->inspection()->first();

        if (! $inspection) {
            throw new NotFoundHttpException(__('No inspection is scheduled for this application.'));
        }

        return $inspection;
    }
}
