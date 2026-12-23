<?php

namespace App\Domain\Documents\Actions;

use App\Enums\AnalysisStatus;
use App\Enums\AnalysisVerdict;
use App\Enums\DocumentStatus;
use App\Models\ApplicationDocument;
use App\Notifications\DocumentFlagged;
use App\Services\DocumentAnalysis\DocumentAnalysis;
use App\Services\DocumentAnalysis\DocumentAnalysisFailed;
use App\Services\DocumentAnalysis\DocumentAnalyzer;
use App\Support\NameMatch;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AnalyzeDocument
{
    public function __construct(private DocumentAnalyzer $analyzer, private QueueDocumentAnalysis $queueAnalysis) {}

    /**
     * Have the model check these files of the document and keep what it read, with the verdict the applicant sees and
     * whether the names on it are the applicant's. The applicant is told at once when a document waiting for review
     * looks wrong, unclear or expired; it still waits for the staff, who decide. Nothing is done when the document's
     * files changed since the check was asked for (the check of the new files follows), or when these very files were
     * already checked, so a check asked for twice runs the model and tells the applicant once.
     *
     * @param  list<int>  $fileIds
     */
    public function handle(ApplicationDocument $document, array $fileIds): void
    {
        if (! $this->stillWanted($document, $fileIds)) {
            return;
        }

        $document->load(['files', 'documentType', 'application.user']);

        try {
            $analysis = $this->analyzer->analyze($document);
        } catch (DocumentAnalysisFailed $exception) {
            Log::warning('Document analysis failed', ['document_id' => $document->id, 'reason' => $exception->getMessage()]);
            $this->queueAnalysis->markFailed($document->id, $fileIds);

            return;
        }

        DB::transaction(function () use ($document, $fileIds, $analysis): void {
            $current = ApplicationDocument::query()->lockForUpdate()->find($document->id);

            if (! $current || ! $this->stillWanted($current, $fileIds)) {
                return;
            }

            $verdict = $this->verdict($document, $analysis);
            $current->update([
                'analysis_status' => AnalysisStatus::Done,
                'analysis_verdict' => $verdict,
                'analysis' => [
                    ...$analysis->toArray(),
                    'name_matches' => NameMatch::any($analysis->names(), [$document->application->owner_name, $document->application->name]),
                    'file_ids' => $fileIds,
                ],
                'analyzed_at' => now(),
            ]);

            if ($verdict->needsAttention() && $current->status === DocumentStatus::Pending) {
                $document->application->user?->notify(new DocumentFlagged($current->setRelation('documentType', $document->documentType)));
            }
        });
    }

    /**
     * Whether the document still has exactly these files, and they weren't checked yet.
     *
     * @param  list<int>  $fileIds
     */
    private function stillWanted(ApplicationDocument $document, array $fileIds): bool
    {
        if ($fileIds === [] || QueueDocumentAnalysis::fileIds($document) !== $fileIds) {
            return false;
        }

        return ! ($document->analysis_status === AnalysisStatus::Done && ($document->analysis['file_ids'] ?? null) === $fileIds);
    }

    /**
     * What to tell the applicant: another paper first (a photo of anything else has no text to read either, and "upload a
     * clearer one" would mislead), then unreadable, then expired. A document is valid through its expiry date where the
     * staff are.
     */
    private function verdict(ApplicationDocument $document, DocumentAnalysis $analysis): AnalysisVerdict
    {
        $today = CarbonImmutable::now(config('etimad.timezone'))->toDateString();

        return match (true) {
            ! $analysis->isRequestedDocument => AnalysisVerdict::WrongDocument,
            ! $analysis->isReadable => AnalysisVerdict::Unreadable,
            $document->documentType->has_expiry && $analysis->expiresOn !== null && $analysis->expiresOn < $today => AnalysisVerdict::Expired,
            default => AnalysisVerdict::Ok,
        };
    }
}
