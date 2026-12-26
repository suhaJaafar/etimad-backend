<?php

use App\ApplicantTypeEnum;
use App\ApplicationSourceEnum;
use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Models\DocumentType;
use App\Models\User;
use App\Services\DocumentFileService;
use Illuminate\Support\Facades\Storage;

it('starts a draft with the applicant\'s details and shows its checklist', function () {
    $user = User::factory()->create();
    DocumentType::factory()->create(['name' => 'Lease']);

    $this->actingAs($user, 'user')->getJson('/api/user/my/application')
        ->assertNotFound()
        ->assertJsonPath('message', 'You have not started an application yet.');

    $this->actingAs($user, 'user')->postJson('/api/user/my/application', applicationDetails())
        ->assertCreated()
        ->assertJsonPath('message', 'Application created successfully.')
        ->assertJsonPath('data.status', ApplicationStatusEnum::Draft->value)
        ->assertJsonPath('data.source', ApplicationSourceEnum::Portal->value)
        ->assertJsonPath('data.phone', '+9647701234567')
        ->assertJsonPath('data.submitted_at', null)
        ->assertJsonPath('data.missing_documents.0.name', 'Lease')
        ->assertJsonMissingPath('data.user')
        ->assertJsonMissingPath('data.created_by');

    $this->actingAs($user, 'user')->getJson('/api/user/my/application')
        ->assertOk()
        ->assertJsonPath('id', $user->application->id)
        ->assertJsonPath('name', 'شركة الأمين للنقل والتوصيل');
});

it('takes the location as optional', function () {
    $this->actingAs(User::factory()->create(), 'user')->postJson('/api/user/my/application', applicationDetails(['latitude' => null, 'longitude' => null, 'landmark' => null]))
        ->assertCreated()
        ->assertJsonPath('data.latitude', null)
        ->assertJsonPath('data.landmark', null);
});

it('requires the details of the company or office', function () {
    $this->actingAs(User::factory()->create(), 'user')->postJson('/api/user/my/application', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type', 'name', 'owner_name', 'phone', 'governorate_id', 'address']);
});

it('keeps one application per account', function () {
    $application = Application::factory()->create();

    $this->actingAs($application->user, 'user')->postJson('/api/user/my/application', applicationDetails())
        ->assertConflict()
        ->assertJsonPath('message', 'You already have an application.');
});

it('lets the applicant correct the details until the application is complete', function () {
    $application = Application::factory()->submitted(ApplicationStatusEnum::Incomplete)->create();
    $user = $application->user;

    $this->actingAs($user, 'user')->putJson('/api/user/my/application', ['landmark' => 'خلف جامع الرحمن', 'phone' => '07801234567'])
        ->assertOk()
        ->assertJsonPath('message', 'Application updated successfully.')
        ->assertJsonPath('data.landmark', 'خلف جامع الرحمن')
        ->assertJsonPath('data.phone', '+9647801234567');

    $application->update(['status' => ApplicationStatusEnum::Complete]);

    $this->actingAs($user, 'user')->putJson('/api/user/my/application', ['landmark' => 'قرب السوق'])
        ->assertConflict()
        ->assertJsonPath('message', 'Your application is complete, so only the staff can change its details now.');
});

it('uploads the documents and follows them on the checklist, without the names of the staff', function () {
    Storage::fake(DocumentFileService::DISK);
    $ids = DocumentType::factory()->create(['name' => 'Manager IDs']);
    $application = Application::factory()->create();

    $this->actingAs($application->user, 'user')->postJson('/api/user/my/application/documents', ['document_type_id' => $ids->id, 'files' => [scan('front.heic', 900, 'image/heic'), scan('back.heic', 900, 'image/heic')]])
        ->assertCreated()
        ->assertJsonPath('message', 'Document uploaded successfully.')
        ->assertJsonPath('data.status', ApplicationStatusEnum::Draft->value)
        ->assertJsonPath('data.documents.0.document.status', DocumentStatusEnum::Pending->value)
        ->assertJsonPath('data.documents.0.document.files.*.name', ['front.heic', 'back.heic'])
        ->assertJsonMissingPath('data.documents.0.document.reviewed_by');
});

it('uploads only the documents its type is asked for', function () {
    $application = Application::factory()->create(['type' => ApplicantTypeEnum::Company]);

    $this->actingAs($application->user, 'user')->postJson('/api/user/my/application/documents', ['document_type_id' => DocumentType::factory()->forOffices()->create()->id, 'files' => [scan()]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['document_type_id' => 'Choose one of the documents your application is asked for.']);
});

it('submits the application, incomplete while documents are missing, and only once', function () {
    $lease = DocumentType::factory()->create();
    $quote = DocumentType::factory()->create();
    $application = Application::factory()->create();
    ApplicationDocument::factory()->for($application)->for($lease)->create();

    $this->actingAs($application->user, 'user')->postJson('/api/user/my/application/submit')
        ->assertOk()
        ->assertJsonPath('message', 'Application submitted successfully.')
        ->assertJsonPath('data.status', ApplicationStatusEnum::Incomplete->value)
        ->assertJsonPath('data.missing_documents.*.id', [$quote->id]);

    expect($application->fresh()->submitted_at)->not->toBeNull();

    $this->actingAs($application->user, 'user')->postJson('/api/user/my/application/submit')
        ->assertConflict()
        ->assertJsonPath('message', 'This application was already submitted.');
});

it('goes to review once every required document is uploaded', function () {
    $lease = DocumentType::factory()->create();
    DocumentType::factory()->optional()->create();
    $application = Application::factory()->create();
    ApplicationDocument::factory()->for($application)->for($lease)->create();

    $this->actingAs($application->user, 'user')->postJson('/api/user/my/application/submit')
        ->assertOk()
        ->assertJsonPath('data.status', ApplicationStatusEnum::UnderReview->value);
});

it('discards a draft with its files, but not a submitted application', function () {
    Storage::fake(DocumentFileService::DISK);
    $draft = Application::factory()->create();
    $document = ApplicationDocument::factory()->for($draft)->create();
    $file = ApplicationDocumentFile::factory()->for($document, 'document')->create(['path' => "applications/{$draft->id}/{$document->id}/page.pdf"]);
    Storage::disk(DocumentFileService::DISK)->put($file->path, '%PDF-1.4');
    $submitted = Application::factory()->submitted()->create();

    $this->actingAs($draft->user, 'user')->deleteJson('/api/user/my/application')
        ->assertOk()
        ->assertJsonPath('message', 'Application deleted successfully.');

    expect(Application::find($draft->id))->toBeNull();
    Storage::disk(DocumentFileService::DISK)->assertMissing($file->path);

    $this->actingAs($submitted->user, 'user')->deleteJson('/api/user/my/application')
        ->assertConflict()
        ->assertJsonPath('message', "A submitted application can't be deleted. Contact the staff to withdraw it.");
});

it('removes a file of its own document, and never reaches the documents of another application', function () {
    Storage::fake(DocumentFileService::DISK);
    $mine = ApplicationDocument::factory()->create();
    [$kept, $removed] = ApplicationDocumentFile::factory()->count(2)->for($mine, 'document')->create();
    $theirs = ApplicationDocument::factory()->create();
    $theirFile = ApplicationDocumentFile::factory()->for($theirs, 'document')->create();
    $user = $mine->application->user;

    $this->actingAs($user, 'user')->deleteJson("/api/user/my/application/documents/{$mine->id}/files/{$removed->id}")
        ->assertOk()
        ->assertJsonPath('data.documents.0.document.files.*.id', [$kept->id]);

    $this->actingAs($user, 'user')->deleteJson("/api/user/my/application/documents/{$theirs->id}/files/{$theirFile->id}")
        ->assertNotFound()
        ->assertJsonPath('message', 'Document not found.');

    expect(ApplicationDocumentFile::find($theirFile->id))->not->toBeNull();
});

it('requires a signed-in applicant', function () {
    $this->getJson('/api/user/my/application')->assertUnauthorized();

    $this->actingAs(adminWith(), 'admin')->getJson('/api/user/my/application')->assertUnauthorized();
});
