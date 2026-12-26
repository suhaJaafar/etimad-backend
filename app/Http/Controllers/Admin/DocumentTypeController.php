<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Modules\DocumentTypes\Actions\CreateDocumentTypeAction;
use App\Http\Modules\DocumentTypes\Actions\DeleteDocumentTypeAction;
use App\Http\Modules\DocumentTypes\Actions\UpdateDocumentTypeAction;
use App\Http\Modules\DocumentTypes\DTOs\CreateDocumentTypeData;
use App\Http\Modules\DocumentTypes\DTOs\DocumentTypeListData;
use App\Http\Modules\DocumentTypes\DTOs\UpdateDocumentTypeData;
use App\Http\Modules\DocumentTypes\Queries\FindDocumentTypeByIdQuery;
use App\Http\Modules\DocumentTypes\Queries\ListDocumentTypesQuery;
use App\Http\Requests\IndexDocumentTypeRequest;
use App\Http\Requests\StoreDocumentTypeRequest;
use App\Http\Requests\UpdateDocumentTypeRequest;
use App\Http\Resources\DocumentTypeResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * The catalogue of documents applications are asked for.
 */
class DocumentTypeController extends Controller
{
    public function __construct(
        private readonly ListDocumentTypesQuery $listDocumentTypesQuery,
        private readonly FindDocumentTypeByIdQuery $findDocumentTypeByIdQuery,
        private readonly CreateDocumentTypeAction $createDocumentTypeAction,
        private readonly UpdateDocumentTypeAction $updateDocumentTypeAction,
        private readonly DeleteDocumentTypeAction $deleteDocumentTypeAction,
    ) {
        $this->middleware('permission:document_types.view')->only(['index', 'show']);
        $this->middleware('permission:document_types.create')->only('store');
        $this->middleware('permission:document_types.edit')->only('update');
        $this->middleware('permission:document_types.delete')->only('destroy');
    }

    public function index(IndexDocumentTypeRequest $request)
    {
        return DocumentTypeResource::collection($this->listDocumentTypesQuery->execute(DocumentTypeListData::fromArray($request->validated(), forStaff: true)));
    }

    public function store(StoreDocumentTypeRequest $request)
    {
        $documentType = $this->createDocumentTypeAction->execute(CreateDocumentTypeData::fromArray($request->validated()));

        return response()->json(['message' => __('Document type created successfully.'), 'data' => new DocumentTypeResource($documentType)], Response::HTTP_CREATED);
    }

    public function show(int $id)
    {
        return response()->json(new DocumentTypeResource($this->findDocumentTypeByIdQuery->execute($id)->loadCount('documents')));
    }

    public function update(UpdateDocumentTypeRequest $request, int $id)
    {
        $documentType = $this->updateDocumentTypeAction->execute($this->findDocumentTypeByIdQuery->execute($id), UpdateDocumentTypeData::fromArray($request->validated()));

        return response()->json(['message' => __('Document type updated successfully.'), 'data' => new DocumentTypeResource($documentType->loadCount('documents'))]);
    }

    public function destroy(int $id)
    {
        $this->deleteDocumentTypeAction->execute($this->findDocumentTypeByIdQuery->execute($id));

        return response()->json(['message' => __('Document type deleted successfully.')]);
    }
}
