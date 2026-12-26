<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Modules\Applications\Queries\FindMyApplicationQuery;
use App\Http\Modules\Documents\Actions\RemoveDocumentFileAction;
use App\Http\Modules\Documents\Actions\UploadDocumentFilesAction;
use App\Http\Modules\Documents\DTOs\UploadDocumentFilesData;
use App\Http\Modules\Documents\Queries\FindApplicationDocumentByIdQuery;
use App\Http\Modules\Documents\Queries\FindDocumentFileByIdQuery;
use App\Http\Requests\UploadDocumentFilesRequest;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The applicant's documents: upload the pages and sides of each, and take a file off one that waits for review.
 * Every response is the whole application, since its checklist and status follow.
 */
class ApplicationDocumentController extends Controller
{
    public function __construct(
        private readonly FindMyApplicationQuery $findMyApplicationQuery,
        private readonly FindApplicationDocumentByIdQuery $findApplicationDocumentByIdQuery,
        private readonly FindDocumentFileByIdQuery $findDocumentFileByIdQuery,
        private readonly UploadDocumentFilesAction $uploadDocumentFilesAction,
        private readonly RemoveDocumentFileAction $removeDocumentFileAction,
    ) {}

    public function store(UploadDocumentFilesRequest $request)
    {
        $application = $this->findMyApplicationQuery->execute($request->user());
        $this->uploadDocumentFilesAction->execute($application, UploadDocumentFilesData::fromArray($request->validated()));

        return response()->json(['message' => __('Document uploaded successfully.'), 'data' => ApplicationController::details($application)], Response::HTTP_CREATED);
    }

    public function destroyFile(Request $request, int $documentId, int $fileId)
    {
        $application = $this->findMyApplicationQuery->execute($request->user());
        $document = $this->findApplicationDocumentByIdQuery->execute($application, $documentId);
        $this->removeDocumentFileAction->execute($application, $document, $this->findDocumentFileByIdQuery->execute($document, $fileId));

        return response()->json(['message' => __('File removed successfully.'), 'data' => ApplicationController::details($application)]);
    }
}
