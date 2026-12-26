<?php

namespace App\Http\Modules\Documents\Actions;

use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\Http\Modules\Applications\Actions\RefreshApplicationStatusAction;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Services\DocumentFileService;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class RemoveDocumentFileAction
{
    public function __construct(
        private readonly DocumentFileService $files,
        private readonly RefreshApplicationStatusAction $refreshStatus,
        private readonly QueueDocumentAnalysisAction $queueAnalysis,
    ) {}

    /**
     * Take a file off a document waiting for review, such as a photo uploaded by mistake. A document left without files
     * is removed, so it shows as not uploaded again; the files left are checked again.
     */
    public function execute(Application $application, ApplicationDocument $document, ApplicationDocumentFile $file): void
    {
        if (ApplicationStatusEnum::from((int) $application->status)->isClosed()) {
            throw new ConflictHttpException(__('This application was rejected, so its documents can\'t change.'));
        }

        if ((int) $document->status !== DocumentStatusEnum::Pending->value) {
            throw new ConflictHttpException(__('Files can only be removed while the document waits for review.'));
        }

        try {
            DB::beginTransaction();

            $file->delete();

            if (! $document->files()->exists()) {
                $document->delete();
            } else {
                $this->queueAnalysis->execute($document);
            }

            $this->refreshStatus->execute($application);

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }

        $this->files->delete([$file->path]);
    }
}
