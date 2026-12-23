<?php

namespace App\Domain\Documents\Queries;

use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindDocumentFile
{
    /**
     * The document's file with this id, or a 404 response.
     */
    public function handle(ApplicationDocument $document, string $id): ApplicationDocumentFile
    {
        $file = $document->files()->find($id);

        if (! $file) {
            throw new NotFoundHttpException(__('File not found.'));
        }

        return $file;
    }
}
