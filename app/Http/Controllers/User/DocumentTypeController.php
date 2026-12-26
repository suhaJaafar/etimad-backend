<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Modules\DocumentTypes\DTOs\DocumentTypeListData;
use App\Http\Modules\DocumentTypes\Queries\ListDocumentTypesQuery;
use App\Http\Requests\IndexDocumentTypeRequest;
use App\Http\Resources\DocumentTypeResource;

/**
 * The documents a company or an office is asked for, so the applicant knows what to prepare before starting.
 */
class DocumentTypeController extends Controller
{
    public function __construct(private readonly ListDocumentTypesQuery $listDocumentTypesQuery) {}

    public function index(IndexDocumentTypeRequest $request)
    {
        return DocumentTypeResource::collection($this->listDocumentTypesQuery->execute(DocumentTypeListData::fromArray($request->validated())));
    }
}
