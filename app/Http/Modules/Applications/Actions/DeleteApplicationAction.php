<?php

namespace App\Http\Modules\Applications\Actions;

use App\Models\Application;
use App\Services\DocumentFileService;

class DeleteApplicationAction
{
    public function __construct(private DocumentFileService $files) {}

    /**
     * Delete the application with its documents and their files, so no copy of the papers is left behind.
     */
    public function execute(Application $application): void
    {
        $application->delete();

        $this->files->deleteApplication($application->id);
    }
}
