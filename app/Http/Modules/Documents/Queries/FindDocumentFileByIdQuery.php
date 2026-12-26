<?php

namespace App\Http\Modules\Documents\Queries;

use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindDocumentFileByIdQuery
{
    /**
     * The document's file with this id, or a 404 response.
     */
    public function execute(ApplicationDocument $document, string $id): ApplicationDocumentFile
    {
        $file = $document->files()->find($id);

        if (! $file) {
            throw new NotFoundHttpException(__('File not found.'));
        }

        return $file;
    }
}
