<?php

namespace App\Http\Controllers\User;

use App\Domain\Applications\Queries\FindMyApplication;
use App\Domain\Documents\Actions\RemoveDocumentFile;
use App\Domain\Documents\Actions\UploadDocumentFiles;
use App\Domain\Documents\Queries\FindApplicationDocument;
use App\Domain\Documents\Queries\FindDocumentFile;
use App\Http\Controllers\Controller;
use App\Http\Requests\UploadDocumentFilesRequest;
use App\Models\DocumentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The applicant's documents: upload the pages and sides of each, and take a file off one that waits for review.
 * Every response is the whole application, since its checklist and status follow.
 */
class ApplicationDocumentController extends Controller
{
    public function store(UploadDocumentFilesRequest $request, FindMyApplication $findMyApplication, UploadDocumentFiles $uploadFiles): JsonResponse
    {
        $application = $findMyApplication->handle($request->user());
        $uploadFiles->handle($application, DocumentType::findOrFail($request->validated('document_type_id')), $request->file('files'));

        return $this->success(ApplicationController::details($application), __('Document uploaded successfully.'), 201);
    }

    public function destroyFile(Request $request, string $documentId, string $fileId, FindMyApplication $findMyApplication, FindApplicationDocument $findDocument, FindDocumentFile $findFile, RemoveDocumentFile $removeFile): JsonResponse
    {
        $application = $findMyApplication->handle($request->user());
        $document = $findDocument->handle($application, $documentId);
        $removeFile->handle($application, $document, $findFile->handle($document, $fileId));

        return $this->success(ApplicationController::details($application), __('File removed successfully.'));
    }
}
