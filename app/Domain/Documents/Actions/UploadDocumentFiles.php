<?php

namespace App\Domain\Documents\Actions;

use App\Domain\Applications\Actions\RefreshApplicationStatus;
use App\Enums\DocumentStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentType;
use App\Services\DocumentFileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UploadDocumentFiles
{
    public function __construct(private DocumentFileService $files, private RefreshApplicationStatus $refreshStatus, private QueueDocumentAnalysis $queueAnalysis) {}

    /**
     * Upload files as the application's document of this type. A document waiting for review gets them after the files
     * it has, so the back of a card can follow its front; a rejected or expired one is replaced and waits for review
     * again. A verified document is locked, and so is every document of a rejected application. Its files are then
     * checked again in the background.
     *
     * @param  list<UploadedFile>  $uploads
     */
    public function handle(Application $application, DocumentType $documentType, array $uploads): ApplicationDocument
    {
        if ($application->status->isClosed()) {
            throw new ConflictHttpException(__('This application was rejected, so its documents can\'t change.'));
        }

        [$document, $replacedPaths] = DB::transaction(function () use ($application, $documentType, $uploads): array {
            $document = $application->documents()->firstOrNew(['document_type_id' => $documentType->id]);
            $replacedPaths = [];

            if ($document->status === DocumentStatus::Verified) {
                throw new ConflictHttpException(__('This document is verified, so it can\'t be changed.'));
            }

            if ($document->status?->needsNewUpload()) {
                $replaced = $document->files()->get();
                $replacedPaths = $replaced->pluck('path')->all();
                $replaced->each->delete();
            } elseif ($document->exists && $document->files()->count() + count($uploads) > ApplicationDocument::MAX_FILES) {
                throw ValidationException::withMessages(['files' => __('A document holds at most :max files. Remove one before adding more.', ['max' => ApplicationDocument::MAX_FILES])]);
            }

            $document->fill([
                'status' => DocumentStatus::Pending,
                'expires_on' => null,
                'rejection_reason' => null,
                'rejection_note' => null,
                'reviewed_by_admin_id' => null,
                'reviewed_at' => null,
            ])->save();

            $this->files->store($document, $uploads);
            $this->refreshStatus->handle($application);
            $this->queueAnalysis->handle($document);

            return [$document, $replacedPaths];
        });

        $this->files->delete($replacedPaths);

        return $document;
    }
}
