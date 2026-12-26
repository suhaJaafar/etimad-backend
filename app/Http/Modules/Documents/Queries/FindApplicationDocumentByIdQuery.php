<?php

namespace App\Http\Modules\Documents\Queries;

use App\Models\Application;
use App\Models\ApplicationDocument;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindApplicationDocumentByIdQuery
{
    /**
     * The application's document with this id, or a 404 response; another application's document is not found.
     */
    public function execute(Application $application, string $id): ApplicationDocument
    {
        $document = $application->documents()->find($id);

        if (! $document) {
            throw new NotFoundHttpException(__('Document not found.'));
        }

        return $document;
    }
}
