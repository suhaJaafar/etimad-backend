<?php

namespace App\Domain\DocumentTypes\Queries;

use App\Models\DocumentType;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindDocumentType
{
    /**
     * The document type with this id, or a 404 response.
     */
    public function handle(string $id): DocumentType
    {
        $documentType = DocumentType::find($id);

        if (! $documentType) {
            throw new NotFoundHttpException(__('Document type not found.'));
        }

        return $documentType;
    }
}
