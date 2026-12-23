<?php

namespace App\Domain\Applications\Queries;

use App\Models\Application;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindApplication
{
    /**
     * The application with this id, or a 404 response.
     */
    public function handle(string $id): Application
    {
        $application = Application::find($id);

        if (! $application) {
            throw new NotFoundHttpException(__('Application not found.'));
        }

        return $application;
    }
}
