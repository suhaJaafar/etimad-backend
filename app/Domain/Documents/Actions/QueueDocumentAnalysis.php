<?php

namespace App\Domain\Documents\Actions;

use App\Enums\AnalysisStatus;
use App\Jobs\AnalyzeDocumentFiles;
use App\Models\ApplicationDocument;
use Illuminate\Support\Facades\DB;

class QueueDocumentAnalysis
{
    /**
     * Check the document's files again in the background, once the changes are saved. Until then it shows as being
     * checked, without the result of the files it had before. The job is for the files the document has now; if they
     * change before it runs, the job for the new files does the work.
     */
    public function handle(ApplicationDocument $document): void
    {
        $document->update([
            'analysis_status' => AnalysisStatus::Pending,
            'analysis_verdict' => null,
            'analysis' => null,
            'analyzed_at' => null,
        ]);

        AnalyzeDocumentFiles::dispatch($document->id, self::fileIds($document))->afterCommit();
    }

    /**
     * Give up on the check of these files, if the document still has them and still waits for their check.
     *
     * @param  list<int>  $fileIds
     */
    public function markFailed(int $documentId, array $fileIds): void
    {
        DB::transaction(function () use ($documentId, $fileIds): void {
            $document = ApplicationDocument::query()->lockForUpdate()->find($documentId);

            if ($document?->analysis_status === AnalysisStatus::Pending && self::fileIds($document) === $fileIds) {
                $document->update(['analysis_status' => AnalysisStatus::Failed]);
            }
        });
    }

    /**
     * The ids of the document's files as they are now, in order: what a check is for.
     *
     * @return list<int>
     */
    public static function fileIds(ApplicationDocument $document): array
    {
        return $document->files()->reorder()->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
