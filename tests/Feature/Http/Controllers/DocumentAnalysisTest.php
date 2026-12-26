<?php

use App\AnalysisStatusEnum;
use App\AnalysisVerdictEnum;
use App\DocumentStatusEnum;
use App\Http\Modules\Documents\Actions\AnalyzeDocumentAction;
use App\Jobs\AnalyzeDocumentFiles;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Models\DocumentType;
use App\Notifications\DocumentFlagged;
use App\Services\DocumentAnalysis\DocumentAnalysis;
use App\Services\DocumentAnalysis\DocumentAnalysisFailed;
use App\Services\DocumentFileService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake(DocumentFileService::DISK);
    Notification::fake();
    $this->lease = DocumentType::factory()->create(['name' => 'Lease']);
    $this->application = Application::factory()->submitted()->create(['name' => 'شركة الأمين للنقل والتوصيل', 'owner_name' => 'علي حسين كاظم']);
});

/**
 * The applicant uploads the files as their lease contract.
 *
 * @param  list<UploadedFile>  $files
 */
function uploadLease(array $files): TestResponse
{
    $application = Application::sole();

    return test()->actingAs($application->user, 'user')->postJson('/api/user/my/application/documents', [
        'document_type_id' => DocumentType::firstWhere('name', 'Lease')->id,
        'files' => $files,
    ]);
}

it('checks an upload at once and tells the applicant only that it looks right', function () {
    uploadLease([scan('lease.pdf')])
        ->assertCreated()
        ->assertJsonPath('data.documents.0.document.analysis.status', AnalysisStatusEnum::Done->value)
        ->assertJsonPath('data.documents.0.document.analysis.verdict', AnalysisVerdictEnum::Ok->value)
        ->assertJsonPath('data.documents.0.document.analysis.message', 'The document looks right. The staff will review it.')
        ->assertJsonMissingPath('data.documents.0.document.analysis.person_names')
        ->assertJsonMissingPath('data.documents.0.document.analysis.note');

    expect(ApplicationDocument::sole()->status)->toBe(DocumentStatusEnum::Pending->value);
    Notification::assertNothingSent();
});

it('tells the applicant to upload again when the files look wrong, leaving the decision to the staff', function (string $file, AnalysisVerdictEnum $verdict, string $message) {
    uploadLease([scan($file)])
        ->assertJsonPath('data.documents.0.document.analysis.verdict', $verdict->value)
        ->assertJsonPath('data.documents.0.document.analysis.message', $message);

    $document = ApplicationDocument::sole();
    expect($document->status)->toBe(DocumentStatusEnum::Pending->value);
    Notification::assertSentTo($this->application->user, DocumentFlagged::class, fn (DocumentFlagged $notification) => $notification->toDatabase($this->application->user) === [
        'title' => 'Check your upload of Lease',
        'body' => $message,
        'data' => ['type' => 'document_flagged', 'application_id' => $this->application->id, 'document_id' => $document->id, 'verdict' => $verdict->value],
    ]);
})->with([
    'out of focus' => ['lease-blurred.jpg', AnalysisVerdictEnum::Unreadable, 'The file is not clear enough to read. Remove it and upload a clearer photo or scan.'],
    'another paper' => ['wrong.pdf', AnalysisVerdictEnum::WrongDocument, 'This does not look like the requested document. Check it and upload the right one.'],
]);

it('works out the verdict: the wrong paper first, then unreadable, then a passed expiry date where the staff are', function (array $read, bool $expires, AnalysisVerdictEnum $verdict) {
    $this->travelTo('2027-03-01 22:00'); // already the 2nd in Baghdad
    $this->lease->update(['has_expiry' => $expires]);
    analyzerAnswering(new DocumentAnalysis(...[...['isReadable' => true, 'isRequestedDocument' => true], ...$read]));

    uploadLease([scan()])->assertJsonPath('data.documents.0.document.analysis.verdict', $verdict->value);
})->with([
    'a photo of something else, with nothing to read' => [['isReadable' => false, 'isRequestedDocument' => false], true, AnalysisVerdictEnum::WrongDocument],
    'the right paper, out of focus' => [['isReadable' => false, 'expiresOn' => '2020-01-01'], true, AnalysisVerdictEnum::Unreadable],
    'another paper' => [['isRequestedDocument' => false, 'expiresOn' => '2020-01-01'], true, AnalysisVerdictEnum::WrongDocument],
    'expired yesterday in Baghdad' => [['expiresOn' => '2027-03-01'], true, AnalysisVerdictEnum::Expired],
    'valid through today' => [['expiresOn' => '2027-03-02'], true, AnalysisVerdictEnum::Ok],
    'a date on a paper that never expires' => [['expiresOn' => '2020-01-01'], false, AnalysisVerdictEnum::Ok],
]);

it('shows the staff what the model read, the expiry it suggests, and whether the names are the applicant\'s', function (array $people, array $organizations, ?bool $matches) {
    analyzerAnswering(new DocumentAnalysis(
        isReadable: true,
        isRequestedDocument: true,
        documentKind: 'عقد إيجار',
        expiresOn: '2028-01-31',
        personNames: $people,
        organizationNames: $organizations,
        fields: [['label' => 'رقم العقد', 'value' => '4471']],
        confidence: 0.82,
        note: 'تأكد من ختم الدلالية.',
        model: 'qwen2.5vl:7b',
    ));
    uploadLease([scan()]);
    $document = ApplicationDocument::sole();

    $this->actingAs(adminWith(['applications.view']), 'admin')->getJson("/api/admin/applications/{$this->application->id}")
        ->assertJsonPath('documents.0.document.analysis', [
            'status' => AnalysisStatusEnum::Done->value,
            'verdict' => AnalysisVerdictEnum::Ok->value,
            'message' => 'The document looks right. The staff will review it.',
            'is_readable' => true,
            'is_requested_document' => true,
            'document_kind' => 'عقد إيجار',
            'suggested_expires_on' => '2028-01-31',
            'name_matches' => $matches,
            'person_names' => $people,
            'organization_names' => $organizations,
            'fields' => [['label' => 'رقم العقد', 'value' => '4471']],
            'confidence' => 0.82,
            'note' => 'تأكد من ختم الدلالية.',
            'model' => 'qwen2.5vl:7b',
            'analyzed_at' => Date::parse($document->analyzed_at)->toJSON(),
        ]);
})->with([
    'the owner, with the grandfather\'s name' => [['علي حسين كاظم جاسم'], [], true],
    'the company, spelled otherwise' => [['حسن جبار'], ['شركة الامين للنقل والتوصيل المحدودة'], true],
    'someone else' => [['حيدر جبار المالكي'], ['شركة دجلة'], false],
    'no name read' => [[], [], null],
]);

it('marks the check failed when the files can\'t be checked, and lets the staff try again', function () {
    analyzerAnswering(new DocumentAnalysisFailed('None of the files could be read as an image.'));
    uploadLease([scan()])
        ->assertCreated()
        ->assertJsonPath('data.documents.0.document.analysis', ['status' => AnalysisStatusEnum::Failed->value, 'verdict' => null, 'message' => null, 'analyzed_at' => null]);
    Notification::assertNothingSent();
    $document = ApplicationDocument::sole();
    $analyze = fn (array $permissions) => $this->actingAs(adminWith($permissions), 'admin')->postJson("/api/admin/applications/{$this->application->id}/documents/{$document->id}/analyze");

    $analyze(['applications.edit'])->assertForbidden();

    analyzerAnswering(new DocumentAnalysis(isReadable: true, isRequestedDocument: true, model: 'qwen2.5vl:7b'));
    $analyze(['applications.review'])
        ->assertStatus(202)
        ->assertJsonPath('message', 'The document will be checked again.')
        ->assertJsonPath('data.documents.0.document.analysis.status', AnalysisStatusEnum::Done->value);
});

it('gives up after the retries when the model can\'t be reached, unless the files changed meanwhile', function () {
    $document = ApplicationDocument::factory()->for($this->application)->create(['document_type_id' => $this->lease->id, 'analysis_status' => AnalysisStatusEnum::Pending]);
    $front = ApplicationDocumentFile::factory()->for($document, 'document')->create();

    (new AnalyzeDocumentFiles($document->id, [$front->id, $front->id + 100]))->failed(new RuntimeException('Connection refused'));
    expect($document->fresh()->analysis_status)->toBe(AnalysisStatusEnum::Pending->value);

    (new AnalyzeDocumentFiles($document->id, [$front->id]))->failed(new RuntimeException('Connection refused'));
    expect($document->fresh()->analysis_status)->toBe(AnalysisStatusEnum::Failed->value);
});

it('drops a result for files that changed while they were checked', function () {
    $document = ApplicationDocument::factory()->for($this->application)->create(['document_type_id' => $this->lease->id, 'analysis_status' => AnalysisStatusEnum::Pending]);
    $front = ApplicationDocumentFile::factory()->for($document, 'document')->create();
    analyzerAnswering(function (ApplicationDocument $document) {
        ApplicationDocumentFile::factory()->for($document, 'document')->create();

        return new DocumentAnalysis(isReadable: false, isRequestedDocument: true);
    });

    (new AnalyzeDocumentFiles($document->id, [$front->id]))->handle(app(AnalyzeDocumentAction::class));

    expect($document->fresh()->analysis_status)->toBe(AnalysisStatusEnum::Pending->value);
    Notification::assertNothingSent();
});

it('runs the model once for the same files, however many checks were asked for', function () {
    $calls = 0;
    analyzerAnswering(function () use (&$calls) {
        $calls++;

        return new DocumentAnalysis(isReadable: false, isRequestedDocument: true);
    });
    $document = ApplicationDocument::factory()->for($this->application)->create(['document_type_id' => $this->lease->id, 'analysis_status' => AnalysisStatusEnum::Pending]);
    $front = ApplicationDocumentFile::factory()->for($document, 'document')->create();

    foreach ([1, 2] as $request) {
        (new AnalyzeDocumentFiles($document->id, [$front->id]))->handle(app(AnalyzeDocumentAction::class));
    }

    expect($calls)->toBe(1)
        ->and($document->fresh()->analysis_verdict)->toBe(AnalysisVerdictEnum::Unreadable->value);
    Notification::assertSentToTimes($this->application->user, DocumentFlagged::class, 1);
});

it('skips a check for files the document no longer has, without asking the model', function () {
    analyzerAnswering(fn () => throw new LogicException('The model should not be asked.'));
    $document = ApplicationDocument::factory()->for($this->application)->create(['document_type_id' => $this->lease->id, 'analysis_status' => AnalysisStatusEnum::Pending]);
    $front = ApplicationDocumentFile::factory()->for($document, 'document')->create();
    ApplicationDocumentFile::factory()->for($document, 'document')->create();

    (new AnalyzeDocumentFiles($document->id, [$front->id]))->handle(app(AnalyzeDocumentAction::class));

    expect($document->fresh()->analysis_status)->toBe(AnalysisStatusEnum::Pending->value);
});

it('checks the files left after one is removed', function () {
    uploadLease([scan('page-1.pdf'), scan('page-2-blurred.pdf')])->assertJsonPath('data.documents.0.document.analysis.verdict', AnalysisVerdictEnum::Unreadable->value);
    $blurred = ApplicationDocumentFile::firstWhere('original_name', 'page-2-blurred.pdf');

    $this->actingAs($this->application->user, 'user')->deleteJson("/api/user/my/application/documents/{$blurred->document->id}/files/{$blurred->id}")
        ->assertOk()
        ->assertJsonPath('data.documents.0.document.analysis.verdict', AnalysisVerdictEnum::Ok->value);
});

it('doesn\'t bother the applicant about a document the staff already reviewed', function () {
    $document = ApplicationDocument::factory()->for($this->application)->verified()->create(['document_type_id' => $this->lease->id]);
    ApplicationDocumentFile::factory()->for($document, 'document')->create(['original_name' => 'blurred.jpg']);

    $this->actingAs(adminWith(['applications.review']), 'admin')->postJson("/api/admin/applications/{$this->application->id}/documents/{$document->id}/analyze")
        ->assertJsonPath('data.documents.0.document.analysis.verdict', AnalysisVerdictEnum::Unreadable->value);

    Notification::assertNothingSent();
});
