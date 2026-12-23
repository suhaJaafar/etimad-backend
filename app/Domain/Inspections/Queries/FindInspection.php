<?php

namespace App\Domain\Inspections\Queries;

use App\Models\Application;
use App\Models\Inspection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindInspection
{
    /**
     * The application's inspection, or a 404 response until one is scheduled.
     */
    public function handle(Application $application): Inspection
    {
        $inspection = $application->inspection()->first();

        if (! $inspection) {
            throw new NotFoundHttpException(__('No inspection is scheduled for this application.'));
        }

        return $inspection;
    }
}
