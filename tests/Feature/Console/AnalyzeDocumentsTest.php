<?php

use App\Enums\AnalysisStatus;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;

it('checks the documents waiting for review that were never checked or whose check failed, or all of them', function () {
    $documents = collect([null, AnalysisStatus::Failed, AnalysisStatus::Done])->map(function (?AnalysisStatus $status) {
        $document = ApplicationDocument::factory()->create(['analysis_status' => $status, 'analyzed_at' => $status ? now()->subWeek() : null]);
        ApplicationDocumentFile::factory()->for($document, 'document')->create();

        return $document;
    });
    $verified = ApplicationDocument::factory()->verified()->create();

    $this->artisan('documents:analyze')->expectsOutput('2 document(s) queued for checking.')->assertSuccessful();

    expect($documents->map(fn (ApplicationDocument $document) => $document->fresh()->analyzed_at?->isToday())->all())->toBe([true, true, false])
        ->and($verified->fresh()->analysis_status)->toBeNull();

    $this->artisan('documents:analyze --all')->expectsOutput('3 document(s) queued for checking.')->assertSuccessful();
    expect($documents->last()->fresh()->analyzed_at->isToday())->toBeTrue();
});
