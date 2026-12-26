<?php

namespace App\Http\Modules\DocumentTypes\Queries;

use App\Models\DocumentType;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindDocumentTypeByIdQuery
{
    /**
     * The document type with this id, or a 404 response.
     */
    public function execute(string $id): DocumentType
    {
        $documentType = DocumentType::find($id);

        if (! $documentType) {
            throw new NotFoundHttpException(__('Document type not found.'));
        }

        return $documentType;
    }
}
