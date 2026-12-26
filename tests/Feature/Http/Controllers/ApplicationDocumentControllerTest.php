<?php

use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Models\DocumentType;
use App\Notifications\ApplicationCompleted;
use App\Notifications\DocumentRejected;
use App\RejectionReasonEnum;
use App\Services\DocumentFileService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('uploads the scans of a paper on the applicant\'s behalf, privately, for review', function () {
    Storage::fake(DocumentFileService::DISK);
    $admin = adminWith(['applications.edit']);
    $lease = DocumentType::factory()->create(['name' => 'Lease']);
    $application = Application::factory()->submitted(ApplicationStatusEnum::Incomplete)->create();

    $this->actingAs($admin, 'admin')->postJson("/api/admin/applications/{$application->id}/documents", [
        'document_type_id' => $lease->id,
        'files' => [scan('page-1.pdf'), scan('page-2.jpg', 500, 'image/jpeg')],
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Document uploaded successfully.')
        ->assertJsonPath('data.status', ApplicationStatusEnum::UnderReview->value)
        ->assertJsonPath('data.documents.0.document.status', DocumentStatusEnum::Pending->value)
        ->assertJsonPath('data.documents.0.document.files.*.name', ['page-1.pdf', 'page-2.jpg'])
        ->assertJsonPath('data.missing_documents', []);

    $files = ApplicationDocument::sole()->files;

    expect($files->pluck('mime_type')->all())->toBe(['application/pdf', 'image/jpeg'])
        ->and($files->first()->path)->toStartWith("applications/{$application->id}/");
    $files->each(fn (ApplicationDocumentFile $file) => Storage::disk(DocumentFileService::DISK)->assertExists($file->path));
});

it('accepts PDFs and every photo format phones send, iPhone HEIC included', function (string $name, string $mimeType) {
    Storage::fake(DocumentFileService::DISK);
    $application = Application::factory()->submitted()->create();

    $this->actingAs(adminWith(['applications.edit']), 'admin')->postJson("/api/admin/applications/{$application->id}/documents", [
        'document_type_id' => DocumentType::factory()->create()->id,
        'files' => [scan($name, 2048, $mimeType)],
    ])
        ->assertCreated()
        ->assertJsonPath('data.documents.0.document.files.0.mime_type', $mimeType);
})->with([
    'pdf' => ['contract.pdf', 'application/pdf'],
    'jpeg' => ['front.jpg', 'image/jpeg'],
    'png' => ['front.png', 'image/png'],
    'webp' => ['front.webp', 'image/webp'],
    'heic' => ['IMG_5351.HEIC', 'image/heic'],
]);

it('rejects an upload that is not a scan, too big, too many, or not a document the application is asked for', function (callable $payload, array $errors) {
    Storage::fake(DocumentFileService::DISK);
    $application = Application::factory()->submitted()->create();

    $this->actingAs(adminWith(['applications.edit']), 'admin')->postJson("/api/admin/applications/{$application->id}/documents", $payload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errors);
})->with([
    'no files' => [fn () => ['document_type_id' => DocumentType::factory()->create()->id, 'files' => []], ['files']],
    'a text file' => [fn () => ['document_type_id' => DocumentType::factory()->create()->id, 'files' => [scan('notes.txt', 10, 'text/plain')]], ['files.0']],
    'over 10 MB' => [fn () => ['document_type_id' => DocumentType::factory()->create()->id, 'files' => [scan('scan.pdf', 10 * 1024 + 1)]], ['files.0']],
    'six at once' => [fn () => ['document_type_id' => DocumentType::factory()->create()->id, 'files' => array_map(fn (int $page) => scan("page-{$page}.pdf"), range(1, 6))], ['files' => 'Upload at most 5 files at a time.']],
    'an office document' => [fn () => ['document_type_id' => DocumentType::factory()->forOffices()->create()->id, 'files' => [scan()]], ['document_type_id' => 'Choose one of the documents your application is asked for.']],
    'a retired document' => [fn () => ['document_type_id' => DocumentType::factory()->inactive()->create()->id, 'files' => [scan()]], ['document_type_id']],
]);

it('adds files to a document waiting for review, up to ten', function () {
    Storage::fake(DocumentFileService::DISK);
    $admin = adminWith(['applications.edit']);
    $ids = DocumentType::factory()->create();
    $application = Application::factory()->submitted()->create();
    $upload = fn (array $files) => $this->actingAs($admin, 'admin')->postJson("/api/admin/applications/{$application->id}/documents", ['document_type_id' => $ids->id, 'files' => $files]);

    $upload([scan('front.jpg', 300, 'image/jpeg')])->assertCreated();
    $upload([scan('back.jpg', 300, 'image/jpeg')])
        ->assertCreated()
        ->assertJsonPath('data.documents.0.document.files.*.name', ['front.jpg', 'back.jpg']);

    $upload(array_map(fn (int $page) => scan("page-{$page}.pdf"), range(1, 5)))->assertCreated();
    $upload(array_map(fn (int $page) => scan("page-{$page}.pdf"), range(6, 9)))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['files' => 'A document holds at most 10 files. Remove one before adding more.']);

    expect(ApplicationDocument::sole()->files()->count())->toBe(7);
});

it('replaces the files of a rejected document, which then waits for review again', function () {
    Storage::fake(DocumentFileService::DISK);
    $application = Application::factory()->submitted(ApplicationStatusEnum::Incomplete)->create();
    $document = ApplicationDocument::factory()->for($application)->rejected()->create(['rejection_note' => 'The stamp is missing.']);
    $old = ApplicationDocumentFile::factory()->for($document, 'document')->create(['path' => "applications/{$application->id}/{$document->id}/old.pdf"]);
    Storage::disk(DocumentFileService::DISK)->put($old->path, '%PDF-1.4');

    $this->actingAs(adminWith(['applications.edit']), 'admin')->postJson("/api/admin/applications/{$application->id}/documents", ['document_type_id' => $document->document_type_id, 'files' => [scan('stamped.pdf')]])
        ->assertCreated()
        ->assertJsonPath('data.status', ApplicationStatusEnum::UnderReview->value)
        ->assertJsonPath('data.documents.0.document.status', DocumentStatusEnum::Pending->value)
        ->assertJsonPath('data.documents.0.document.rejection_reason', null)
        ->assertJsonPath('data.documents.0.document.rejection_note', null)
        ->assertJsonPath('data.documents.0.document.files.*.name', ['stamped.pdf']);

    expect(ApplicationDocumentFile::find($old->id))->toBeNull();
    Storage::disk(DocumentFileService::DISK)->assertMissing($old->path);
});

it('keeps a rejected document as it was when the disk can\'t store the new files, leaving none of them behind', function () {
    Exceptions::fake();
    $disk = Storage::fake(DocumentFileService::DISK);
    $admin = adminWith(['applications.view', 'applications.edit']);
    $application = Application::factory()->submitted(ApplicationStatusEnum::Incomplete)->create();
    $document = ApplicationDocument::factory()->for($application)->rejected()->create();
    $old = ApplicationDocumentFile::factory()->for($document, 'document')->create(['path' => "applications/{$application->id}/{$document->id}/old.pdf"]);
    $disk->put($old->path, '%PDF-1.4');

    // The disk fills up after the first page. It doesn't throw (config/filesystems.php), so the write comes back false.
    $writes = 0;
    $full = Mockery::mock($disk);
    $full->shouldReceive('putFileAs')->andReturnUsing(function (...$arguments) use ($disk, &$writes) {
        return ++$writes === 1 ? $disk->putFileAs(...$arguments) : false;
    });
    Storage::set(DocumentFileService::DISK, $full);

    $this->actingAs($admin, 'admin')->postJson("/api/admin/applications/{$application->id}/documents", ['document_type_id' => $document->document_type_id, 'files' => [scan('page-1.pdf'), scan('page-2.pdf')]])
        ->assertInternalServerError();

    Exceptions::assertReported(fn (RuntimeException $e) => str_contains($e->getMessage(), "applications/{$application->id}/{$document->id}"));
    expect($document->fresh()->status)->toBe(DocumentStatusEnum::Rejected->value)
        ->and($document->files()->pluck('path')->all())->toBe([$old->path])
        ->and($disk->allFiles('applications'))->toBe([$old->path]);

    $this->actingAs($admin, 'admin')->getJson("/api/admin/applications/{$application->id}")
        ->assertOk()
        ->assertJsonPath('status', ApplicationStatusEnum::Incomplete->value);
});

it('refuses to change a verified document', function () {
    Storage::fake(DocumentFileService::DISK);
    $document = ApplicationDocument::factory()->for(Application::factory()->submitted())->verified()->create();

    $this->actingAs(adminWith(['applications.edit']), 'admin')->postJson("/api/admin/applications/{$document->application_id}/documents", ['document_type_id' => $document->document_type_id, 'files' => [scan()]])
        ->assertConflict()
        ->assertJsonPath('message', "This document is verified, so it can't be changed.");
});

it('removes a file uploaded by mistake, and the document with its last file', function () {
    Storage::fake(DocumentFileService::DISK);
    $admin = adminWith(['applications.edit']);
    $application = Application::factory()->submitted(ApplicationStatusEnum::UnderReview)->create();
    $document = ApplicationDocument::factory()->for($application)->create();
    [$front, $back] = ApplicationDocumentFile::factory()->count(2)->for($document, 'document')
        ->sequence(['path' => 'applications/front.jpg', 'sort_order' => 1], ['path' => 'applications/back.jpg', 'sort_order' => 2])
        ->create();
    Storage::disk(DocumentFileService::DISK)->put($front->path, 'front');
    Storage::disk(DocumentFileService::DISK)->put($back->path, 'back');
    $remove = fn (ApplicationDocumentFile $file) => $this->actingAs($admin, 'admin')->deleteJson("/api/admin/applications/{$application->id}/documents/{$document->id}/files/{$file->id}");

    $remove($back)
        ->assertOk()
        ->assertJsonPath('message', 'File removed successfully.')
        ->assertJsonPath('data.documents.0.document.files.*.id', [$front->id]);
    Storage::disk(DocumentFileService::DISK)->assertMissing($back->path);

    $remove($front)
        ->assertOk()
        ->assertJsonPath('data.documents.0.document', null)
        ->assertJsonPath('data.status', ApplicationStatusEnum::Incomplete->value);

    expect(ApplicationDocument::find($document->id))->toBeNull();
});

it('keeps the files of a reviewed document, and finds no document of another application', function () {
    $admin = adminWith(['applications.edit']);
    $application = Application::factory()->submitted()->create();
    $verified = ApplicationDocument::factory()->for($application)->verified()->create();
    $file = ApplicationDocumentFile::factory()->for($verified, 'document')->create();
    $other = Application::factory()->submitted()->create();

    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/applications/{$application->id}/documents/{$verified->id}/files/{$file->id}")
        ->assertConflict()
        ->assertJsonPath('message', 'Files can only be removed while the document waits for review.');

    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/applications/{$other->id}/documents/{$verified->id}/files/{$file->id}")
        ->assertNotFound()
        ->assertJsonPath('message', 'Document not found.');

    expect(ApplicationDocumentFile::find($file->id))->not->toBeNull();
});

it('verifies a document with the date it expires on, and tells the applicant once the application is complete', function () {
    Notification::fake();
    $this->travelTo('2027-01-10 09:00');
    $admin = adminWith(['applications.review']);
    $license = DocumentType::factory()->expiring()->create();
    $application = Application::factory()->submitted(ApplicationStatusEnum::UnderReview)->create();
    $document = ApplicationDocument::factory()->for($application)->for($license)->create();

    $this->actingAs($admin, 'admin')->postJson("/api/admin/applications/{$application->id}/documents/{$document->id}/verify", ['expires_on' => '2027-12-31'])
        ->assertOk()
        ->assertJsonPath('message', 'Document verified.')
        ->assertJsonPath('data.status', ApplicationStatusEnum::Complete->value)
        ->assertJsonPath('data.documents.0.document.status', DocumentStatusEnum::Verified->value)
        ->assertJsonPath('data.documents.0.document.expires_on', '2027-12-31')
        ->assertJsonPath('data.documents.0.document.reviewed_by', ['id' => $admin->id, 'name' => $admin->name]);

    Notification::assertSentTo($application->user, ApplicationCompleted::class);
});

it('needs the expiry date of a document that expires, and refuses one already past', function (array $payload, array $errors) {
    $this->travelTo('2027-01-10 09:00');
    $document = ApplicationDocument::factory()->for(Application::factory()->submitted())->for(DocumentType::factory()->expiring())->create();

    $this->actingAs(adminWith(['applications.review']), 'admin')->postJson("/api/admin/applications/{$document->application_id}/documents/{$document->id}/verify", $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errors);

    expect($document->fresh()->status)->toBe(DocumentStatusEnum::Pending->value);
})->with([
    'no date' => [[], ['expires_on' => 'Enter the date this document expires on.']],
    'yesterday' => [['expires_on' => '2027-01-09'], ['expires_on' => 'This document has already expired. Reject it instead.']],
]);

it('keeps no expiry date on a document that does not expire', function () {
    $document = ApplicationDocument::factory()->for(Application::factory()->submitted())->create();

    $this->actingAs(adminWith(['applications.review']), 'admin')->postJson("/api/admin/applications/{$document->application_id}/documents/{$document->id}/verify", ['expires_on' => now()->addYear()->toDateString()])
        ->assertOk()
        ->assertJsonPath('data.documents.0.document.expires_on', null);
});

it('rejects a document with the reason, and tells the applicant what to fix', function () {
    Notification::fake();
    $admin = adminWith(['applications.review']);
    $lease = DocumentType::factory()->create(['name' => 'عقد الإيجار']);
    $application = Application::factory()->submitted(ApplicationStatusEnum::UnderReview)->create();
    $document = ApplicationDocument::factory()->for($application)->for($lease)->create();

    $this->actingAs($admin, 'admin')->postJson("/api/admin/applications/{$application->id}/documents/{$document->id}/reject", ['reason' => RejectionReasonEnum::Other->value, 'note' => 'غير مختوم من مكتب الدلالية.'])
        ->assertOk()
        ->assertJsonPath('message', 'Document rejected.')
        ->assertJsonPath('data.status', ApplicationStatusEnum::Incomplete->value)
        ->assertJsonPath('data.documents.0.document.status', DocumentStatusEnum::Rejected->value)
        ->assertJsonPath('data.documents.0.document.rejection_reason', RejectionReasonEnum::Other->value)
        ->assertJsonPath('data.missing_documents.0.name', 'عقد الإيجار');

    Notification::assertSentTo($application->user, DocumentRejected::class, function (DocumentRejected $notification) use ($application, $document) {
        $stored = $notification->toDatabase($application->user);

        return $stored['body'] === 'عقد الإيجار was rejected: Another reason. غير مختوم من مكتب الدلالية.'
            && $stored['data'] === ['type' => 'document_rejected', 'application_id' => $application->id, 'document_id' => $document->id];
    });
});

it('needs a known reason, and a note when the reason is "other"', function (array $payload, array $errors) {
    $document = ApplicationDocument::factory()->for(Application::factory()->submitted())->create();

    $this->actingAs(adminWith(['applications.review']), 'admin')->postJson("/api/admin/applications/{$document->application_id}/documents/{$document->id}/reject", $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errors);
})->with([
    'no reason' => [[], ['reason']],
    'an unknown reason' => [['reason' => 9], ['reason']],
    'other without a note' => [['reason' => RejectionReasonEnum::Other->value], ['note' => 'Say what is wrong with the document.']],
]);

it('lets the staff correct a review, but not review an expired document or the documents of a draft', function () {
    $admin = adminWith(['applications.review']);
    $application = Application::factory()->submitted()->create();
    $verified = ApplicationDocument::factory()->for($application)->verified()->create();
    $rejected = ApplicationDocument::factory()->for($application)->rejected()->create();
    $expired = ApplicationDocument::factory()->for($application)->expired()->create();
    $ofDraft = ApplicationDocument::factory()->create();
    $review = fn (string $action, ApplicationDocument $document, array $payload = []) => $this->actingAs($admin, 'admin')
        ->postJson("/api/admin/applications/{$document->application_id}/documents/{$document->id}/{$action}", $payload);

    $review('reject', $verified, ['reason' => RejectionReasonEnum::Unclear->value])->assertOk();
    $review('verify', $rejected)->assertOk();
    $review('verify', $expired)->assertConflict()->assertJsonPath('message', 'Only a document waiting for review or rejected can be verified.');
    $review('reject', $expired, ['reason' => RejectionReasonEnum::Unclear->value])->assertConflict()->assertJsonPath('message', 'Only a document waiting for review or verified can be rejected.');
    $review('verify', $ofDraft)->assertConflict()->assertJsonPath('message', "This application is not submitted yet, so its documents can't be reviewed.");

    expect($verified->fresh()->status)->toBe(DocumentStatusEnum::Rejected->value)
        ->and($rejected->fresh()->status)->toBe(DocumentStatusEnum::Verified->value)
        ->and($ofDraft->fresh()->status)->toBe(DocumentStatusEnum::Pending->value);
});

it('reviews the documents of an application without an account without notifying anyone', function () {
    Notification::fake();
    $document = ApplicationDocument::factory()->for(Application::factory()->walkIn())->create();

    $this->actingAs(adminWith(['applications.review']), 'admin')->postJson("/api/admin/applications/{$document->application_id}/documents/{$document->id}/reject", ['reason' => RejectionReasonEnum::Unclear->value])
        ->assertOk();

    Notification::assertNothingSent();
});

it('separates the permission to handle documents from the permission to review them', function (string $method, string $uri, array $permissions) {
    $application = Application::factory()->submitted()->create();
    $document = ApplicationDocument::factory()->for($application)->create();
    $file = ApplicationDocumentFile::factory()->for($document, 'document')->create();
    $uri = str_replace(['{application}', '{document}', '{file}'], [$application->id, $document->id, $file->id], $uri);

    $this->actingAs(adminWith($permissions), 'admin')->json($method, $uri)->assertForbidden();
})->with([
    'upload without edit' => ['POST', '/api/admin/applications/{application}/documents', ['applications.view', 'applications.review']],
    'remove a file without edit' => ['DELETE', '/api/admin/applications/{application}/documents/{document}/files/{file}', ['applications.view', 'applications.review']],
    'verify without review' => ['POST', '/api/admin/applications/{application}/documents/{document}/verify', ['applications.view', 'applications.edit']],
    'reject without review' => ['POST', '/api/admin/applications/{application}/documents/{document}/reject', ['applications.view', 'applications.edit']],
]);
