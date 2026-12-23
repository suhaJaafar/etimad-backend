<?php

namespace App\Http\Controllers\Admin;

use App\Domain\DocumentTypes\Actions\CreateDocumentType;
use App\Domain\DocumentTypes\Actions\DeleteDocumentType;
use App\Domain\DocumentTypes\Actions\UpdateDocumentType;
use App\Domain\DocumentTypes\Queries\FindDocumentType;
use App\Domain\DocumentTypes\Queries\ListDocumentTypes;
use App\Enums\ApplicantType;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexDocumentTypeRequest;
use App\Http\Requests\StoreDocumentTypeRequest;
use App\Http\Requests\UpdateDocumentTypeRequest;
use App\Http\Resources\DocumentTypeResource;
use Illuminate\Http\JsonResponse;

/**
 * The catalogue of documents applications are asked for.
 */
class DocumentTypeController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:document_types.view')->only(['index', 'show']);
        $this->middleware('permission:document_types.create')->only('store');
        $this->middleware('permission:document_types.edit')->only('update');
        $this->middleware('permission:document_types.delete')->only('destroy');
    }

    public function index(IndexDocumentTypeRequest $request, ListDocumentTypes $listDocumentTypes): JsonResponse
    {
        $type = $request->filled('type') ? ApplicantType::from((int) $request->validated('type')) : null;

        return $this->success(DocumentTypeResource::collection($listDocumentTypes->handle($type, forStaff: true)));
    }

    public function store(StoreDocumentTypeRequest $request, CreateDocumentType $createDocumentType): JsonResponse
    {
        return $this->success(new DocumentTypeResource($createDocumentType->handle($request->validated())), __('Document type created successfully.'), 201);
    }

    public function show(string $id, FindDocumentType $findDocumentType): JsonResponse
    {
        return $this->success(new DocumentTypeResource($findDocumentType->handle($id)->loadCount('documents')));
    }

    public function update(UpdateDocumentTypeRequest $request, string $id, FindDocumentType $findDocumentType, UpdateDocumentType $updateDocumentType): JsonResponse
    {
        $documentType = $updateDocumentType->handle($findDocumentType->handle($id), $request->validated());

        return $this->success(new DocumentTypeResource($documentType->loadCount('documents')), __('Document type updated successfully.'));
    }

    public function destroy(string $id, FindDocumentType $findDocumentType, DeleteDocumentType $deleteDocumentType): JsonResponse
    {
        $deleteDocumentType->handle($findDocumentType->handle($id));

        return $this->success(message: __('Document type deleted successfully.'));
    }
}
