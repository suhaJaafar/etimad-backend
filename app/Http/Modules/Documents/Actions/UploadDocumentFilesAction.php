<?php

namespace App\Http\Modules\Documents\Actions;

use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\Http\Modules\Applications\Actions\RefreshApplicationStatusAction;
use App\Http\Modules\Documents\DTOs\UploadDocumentFilesData;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentType;
use App\Services\DocumentFileService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UploadDocumentFilesAction
{
    public function __construct(
        private readonly DocumentFileService $files,
        private readonly RefreshApplicationStatusAction $refreshStatus,
        private readonly QueueDocumentAnalysisAction $queueAnalysis,
    ) {}

    /**
     * Upload files as the application's document of this type. A document waiting for review gets them after the files
     * it has, so the back of a card can follow its front; a rejected or expired one is replaced and waits for review
     * again. A verified document is locked, and so is every document of a rejected application. Its files are then
     * checked again in the background.
     */
    public function execute(Application $application, UploadDocumentFilesData $data): ApplicationDocument
    {
        if (ApplicationStatusEnum::from((int) $application->status)->isClosed()) {
            throw new ConflictHttpException(__('This application was rejected, so its documents can\'t change.'));
        }

        $documentType = DocumentType::findOrFail($data->documentTypeId);
        $replacedPaths = [];

        try {
            DB::beginTransaction();

            $document = $application->documents()->firstOrNew(['document_type_id' => $documentType->id]);

            if ((int) $document->status === DocumentStatusEnum::Verified->value) {
                throw new ConflictHttpException(__('This document is verified, so it can\'t be changed.'));
            }

            if ($document->status !== null && DocumentStatusEnum::from((int) $document->status)->needsNewUpload()) {
                $replaced = $document->files()->get();
                $replacedPaths = $replaced->pluck('path')->all();
                $replaced->each->delete();
            } elseif ($document->exists && $document->files()->count() + count($data->files) > ApplicationDocument::MAX_FILES) {
                throw ValidationException::withMessages(['files' => __('A document holds at most :max files. Remove one before adding more.', ['max' => ApplicationDocument::MAX_FILES])]);
            }

            $document->fill([
                'status' => DocumentStatusEnum::Pending->value,
                'expires_on' => null,
                'rejection_reason' => null,
                'rejection_note' => null,
                'reviewed_by_admin_id' => null,
                'reviewed_at' => null,
            ])->save();

            $this->files->store($document, $data->files);
            $this->refreshStatus->execute($application);
            $this->queueAnalysis->execute($document);

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }

        $this->files->delete($replacedPaths);

        return $document;
    }
}
