<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Modules\Applications\Queries\FindApplicationByIdQuery;
use App\Http\Modules\Documents\Actions\QueueDocumentAnalysisAction;
use App\Http\Modules\Documents\Actions\RejectDocumentAction;
use App\Http\Modules\Documents\Actions\RemoveDocumentFileAction;
use App\Http\Modules\Documents\Actions\UploadDocumentFilesAction;
use App\Http\Modules\Documents\Actions\VerifyDocumentAction;
use App\Http\Modules\Documents\DTOs\RejectDocumentData;
use App\Http\Modules\Documents\DTOs\UploadDocumentFilesData;
use App\Http\Modules\Documents\DTOs\VerifyDocumentData;
use App\Http\Modules\Documents\Queries\FindApplicationDocumentByIdQuery;
use App\Http\Modules\Documents\Queries\FindDocumentFileByIdQuery;
use App\Http\Requests\RejectDocumentRequest;
use App\Http\Requests\UploadDocumentFilesRequest;
use App\Http\Requests\VerifyDocumentRequest;
use Symfony\Component\HttpFoundation\Response;

/**
 * The documents of an application, for the staff: uploading on the applicant's behalf (a scan of the paper they
 * brought) and the review, verify or reject. Every response is the whole application, since its status follows.
 */
class ApplicationDocumentController extends Controller
{
    public function __construct(
        private readonly FindApplicationByIdQuery $findApplicationByIdQuery,
        private readonly FindApplicationDocumentByIdQuery $findApplicationDocumentByIdQuery,
        private readonly FindDocumentFileByIdQuery $findDocumentFileByIdQuery,
        private readonly UploadDocumentFilesAction $uploadDocumentFilesAction,
        private readonly RemoveDocumentFileAction $removeDocumentFileAction,
        private readonly VerifyDocumentAction $verifyDocumentAction,
        private readonly RejectDocumentAction $rejectDocumentAction,
        private readonly QueueDocumentAnalysisAction $queueDocumentAnalysisAction,
    ) {
        $this->middleware('permission:applications.edit')->only(['store', 'destroyFile']);
        $this->middleware('permission:applications.review')->only(['verify', 'reject', 'analyze']);
    }

    public function store(UploadDocumentFilesRequest $request, int $id)
    {
        $application = $this->findApplicationByIdQuery->execute($id);
        $this->uploadDocumentFilesAction->execute($application, UploadDocumentFilesData::fromArray($request->validated()));

        return response()->json(['message' => __('Document uploaded successfully.'), 'data' => ApplicationController::details($application)], Response::HTTP_CREATED);
    }

    public function destroyFile(int $id, int $documentId, int $fileId)
    {
        $application = $this->findApplicationByIdQuery->execute($id);
        $document = $this->findApplicationDocumentByIdQuery->execute($application, $documentId);
        $this->removeDocumentFileAction->execute($application, $document, $this->findDocumentFileByIdQuery->execute($document, $fileId));

        return response()->json(['message' => __('File removed successfully.'), 'data' => ApplicationController::details($application)]);
    }

    public function verify(VerifyDocumentRequest $request, int $id, int $documentId)
    {
        $application = $this->findApplicationByIdQuery->execute($id);
        $document = $this->findApplicationDocumentByIdQuery->execute($application, $documentId);
        $this->verifyDocumentAction->execute($application, $document, $request->user(), VerifyDocumentData::fromArray($request->validated()));

        return response()->json(['message' => __('Document verified.'), 'data' => ApplicationController::details($application)]);
    }

    public function reject(RejectDocumentRequest $request, int $id, int $documentId)
    {
        $application = $this->findApplicationByIdQuery->execute($id);
        $document = $this->findApplicationDocumentByIdQuery->execute($application, $documentId);
        $this->rejectDocumentAction->execute($application, $document, $request->user(), RejectDocumentData::fromArray($request->validated()));

        return response()->json(['message' => __('Document rejected.'), 'data' => ApplicationController::details($application)]);
    }

    /**
     * Check the document's files again, such as after a check failed or the model changed. The result follows in the background.
     */
    public function analyze(int $id, int $documentId)
    {
        $application = $this->findApplicationByIdQuery->execute($id);
        $this->queueDocumentAnalysisAction->execute($this->findApplicationDocumentByIdQuery->execute($application, $documentId));

        return response()->json(['message' => __('The document will be checked again.'), 'data' => ApplicationController::details($application)], Response::HTTP_ACCEPTED);
    }
}
