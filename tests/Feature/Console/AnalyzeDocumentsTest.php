<?php

use App\AnalysisStatusEnum;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use Illuminate\Support\Facades\Date;

it('checks the documents waiting for review that were never checked or whose check failed, or all of them', function () {
    $documents = collect([null, AnalysisStatusEnum::Failed, AnalysisStatusEnum::Done])->map(function (?AnalysisStatusEnum $status) {
        $document = ApplicationDocument::factory()->create(['analysis_status' => $status, 'analyzed_at' => $status ? now()->subWeek() : null]);
        ApplicationDocumentFile::factory()->for($document, 'document')->create();

        return $document;
    });
    $verified = ApplicationDocument::factory()->verified()->create();

    $this->artisan('documents:analyze')->expectsOutput('2 document(s) queued for checking.')->assertSuccessful();

    expect($documents->map(fn (ApplicationDocument $document) => ($at = $document->fresh()->analyzed_at) ? Date::parse($at)->isToday() : null)->all())->toBe([true, true, false])
        ->and($verified->fresh()->analysis_status)->toBeNull();

    $this->artisan('documents:analyze --all')->expectsOutput('3 document(s) queued for checking.')->assertSuccessful();
    expect(Date::parse($documents->last()->fresh()->analyzed_at)->isToday())->toBeTrue();
});
