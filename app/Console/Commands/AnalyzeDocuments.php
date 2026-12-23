<?php

namespace App\Console\Commands;

use App\Domain\Documents\Actions\QueueDocumentAnalysis;
use App\Enums\AnalysisStatus;
use App\Enums\DocumentStatus;
use App\Models\ApplicationDocument;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('documents:analyze {--all : Check every document waiting for review again, such as after the model changed}')]
#[Description('Check the files of the documents waiting for review that were never checked or whose check failed')]
class AnalyzeDocuments extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(QueueDocumentAnalysis $queueAnalysis): int
    {
        $documents = ApplicationDocument::query()
            ->where('status', DocumentStatus::Pending)
            ->unless($this->option('all'), fn ($query) => $query->where(fn ($unchecked) => $unchecked
                ->whereNull('analysis_status')
                ->orWhere('analysis_status', AnalysisStatus::Failed)))
            ->get();

        $documents->each(fn (ApplicationDocument $document) => $queueAnalysis->handle($document));

        $this->info("{$documents->count()} document(s) queued for checking.");

        return self::SUCCESS;
    }
}
