<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Applications\Queries\FindApplication;
use App\Domain\Documents\Actions\QueueDocumentAnalysis;
use App\Domain\Documents\Actions\RejectDocument;
use App\Domain\Documents\Actions\RemoveDocumentFile;
use App\Domain\Documents\Actions\UploadDocumentFiles;
use App\Domain\Documents\Actions\VerifyDocument;
use App\Domain\Documents\Queries\FindApplicationDocument;
use App\Domain\Documents\Queries\FindDocumentFile;
use App\Enums\RejectionReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectDocumentRequest;
use App\Http\Requests\UploadDocumentFilesRequest;
use App\Http\Requests\VerifyDocumentRequest;
use App\Models\DocumentType;
use Illuminate\Http\JsonResponse;

/**
 * The documents of an application, for the staff: uploading on the applicant's behalf (a scan of the paper they
 * brought) and the review, verify or reject. Every response is the whole application, since its status follows.
 */
class ApplicationDocumentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:applications.edit')->only(['store', 'destroyFile']);
        $this->middleware('permission:applications.review')->only(['verify', 'reject', 'analyze']);
    }

    public function store(UploadDocumentFilesRequest $request, string $id, FindApplication $findApplication, UploadDocumentFiles $uploadFiles): JsonResponse
    {
        $application = $findApplication->handle($id);
        $uploadFiles->handle($application, DocumentType::findOrFail($request->validated('document_type_id')), $request->file('files'));

        return $this->success(ApplicationController::details($application), __('Document uploaded successfully.'), 201);
    }

    public function destroyFile(string $id, string $documentId, string $fileId, FindApplication $findApplication, FindApplicationDocument $findDocument, FindDocumentFile $findFile, RemoveDocumentFile $removeFile): JsonResponse
    {
        $application = $findApplication->handle($id);
        $document = $findDocument->handle($application, $documentId);
        $removeFile->handle($application, $document, $findFile->handle($document, $fileId));

        return $this->success(ApplicationController::details($application), __('File removed successfully.'));
    }

    public function verify(VerifyDocumentRequest $request, string $id, string $documentId, FindApplication $findApplication, FindApplicationDocument $findDocument, VerifyDocument $verifyDocument): JsonResponse
    {
        $application = $findApplication->handle($id);
        $verifyDocument->handle($application, $findDocument->handle($application, $documentId), $request->user(), $request->validated('expires_on'));

        return $this->success(ApplicationController::details($application), __('Document verified.'));
    }

    public function reject(RejectDocumentRequest $request, string $id, string $documentId, FindApplication $findApplication, FindApplicationDocument $findDocument, RejectDocument $rejectDocument): JsonResponse
    {
        $application = $findApplication->handle($id);
        $rejectDocument->handle(
            $application,
            $findDocument->handle($application, $documentId),
            $request->user(),
            RejectionReason::from((int) $request->validated('reason')),
            $request->validated('note'),
        );

        return $this->success(ApplicationController::details($application), __('Document rejected.'));
    }

    /**
     * Check the document's files again, such as after a check failed or the model changed. The result follows in the background.
     */
    public function analyze(string $id, string $documentId, FindApplication $findApplication, FindApplicationDocument $findDocument, QueueDocumentAnalysis $queueAnalysis): JsonResponse
    {
        $application = $findApplication->handle($id);
        $queueAnalysis->handle($findDocument->handle($application, $documentId));

        return $this->success(ApplicationController::details($application), __('The document will be checked again.'), 202);
    }
}
