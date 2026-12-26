<?php

namespace App\Jobs;

use App\Http\Modules\Documents\Actions\AnalyzeDocumentAction;
use App\Http\Modules\Documents\Actions\QueueDocumentAnalysisAction;
use App\Models\ApplicationDocument;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Checks a document's files in the background after an upload (see QueueDocumentAnalysisAction). A model that can't be
 * reached is tried again a few times; after that the check is marked failed and the staff review the document as usual.
 */
class AnalyzeDocumentFiles implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Seconds before each retry.
     *
     * @var list<int>
     */
    public array $backoff = [60, 300];

    /**
     * Longer than services.ollama.timeout, and shorter than the queue's retry_after.
     */
    public int $timeout = 360;

    /**
     * @param  list<int>  $fileIds  the files the document had when the check was asked for
     */
    public function __construct(public int $documentId, public array $fileIds) {}

    public function handle(AnalyzeDocumentAction $analyzeDocument): void
    {
        $document = ApplicationDocument::query()->find($this->documentId);

        if ($document) {
            $analyzeDocument->execute($document, $this->fileIds);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(QueueDocumentAnalysisAction::class)->markFailed($this->documentId, $this->fileIds);
    }
}
