<?php

namespace App\Domain\Documents\Actions;

use App\Domain\Applications\Actions\RefreshApplicationStatus;
use App\Enums\DocumentStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Services\DocumentFileService;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class RemoveDocumentFile
{
    public function __construct(private DocumentFileService $files, private RefreshApplicationStatus $refreshStatus, private QueueDocumentAnalysis $queueAnalysis) {}

    /**
     * Take a file off a document waiting for review, such as a photo uploaded by mistake. A document left without files
     * is removed, so it shows as not uploaded again; the files left are checked again.
     */
    public function handle(Application $application, ApplicationDocument $document, ApplicationDocumentFile $file): void
    {
        if ($application->status->isClosed()) {
            throw new ConflictHttpException(__('This application was rejected, so its documents can\'t change.'));
        }

        if ($document->status !== DocumentStatus::Pending) {
            throw new ConflictHttpException(__('Files can only be removed while the document waits for review.'));
        }

        DB::transaction(function () use ($application, $document, $file): void {
            $file->delete();

            if (! $document->files()->exists()) {
                $document->delete();
            } else {
                $this->queueAnalysis->handle($document);
            }

            $this->refreshStatus->handle($application);
        });

        $this->files->delete([$file->path]);
    }
}
