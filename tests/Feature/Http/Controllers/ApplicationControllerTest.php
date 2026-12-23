<?php

use App\Enums\ApplicantType;
use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Models\Activity;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use App\Models\DocumentType;
use App\Models\Governorate;
use App\Models\User;
use App\Services\DocumentFileService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('lists the applications newest first, with counts per status that follow the other filters', function () {
    $admin = adminWith(['applications.view']);
    $draft = Application::factory()->create();
    $incomplete = Application::factory()->submitted(ApplicationStatus::Incomplete)->create();
    $complete = Application::factory()->submitted(ApplicationStatus::Complete)->create();
    $office = Application::factory()->office()->submitted(ApplicationStatus::Complete)->create();

    $this->actingAs($admin, 'admin')->getJson('/api/admin/applications')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$office->id, $complete->id, $incomplete->id, $draft->id])
        ->assertJsonPath('counts', [1 => 1, 2 => 0, 3 => 1, 4 => 2, 5 => 0, 6 => 0, 7 => 0, 8 => 0, 9 => 0])
        ->assertJsonPath('meta.total', 4);

    $this->actingAs($admin, 'admin')->getJson('/api/admin/applications?status=4&type=1')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$complete->id])
        ->assertJsonPath('counts', [1 => 1, 2 => 0, 3 => 1, 4 => 1, 5 => 0, 6 => 0, 7 => 0, 8 => 0, 9 => 0]);
});

it('filters by source, governorate, submission date and the documents waiting for review', function () {
    $admin = adminWith(['applications.view']);
    $basra = Governorate::factory()->create();
    $this->travelTo('2027-03-01 10:00');
    $old = Application::factory()->submitted()->create();
    $this->travelTo('2027-03-10 10:00');
    $walkIn = Application::factory()->walkIn()->create(['governorate_id' => $basra->id]);
    $waiting = Application::factory()->submitted(ApplicationStatus::UnderReview)->create();
    ApplicationDocument::factory()->for($waiting)->create();
    $draftWithUpload = Application::factory()->create();
    ApplicationDocument::factory()->for($draftWithUpload)->create();

    $ids = fn (string $query) => $this->actingAs($admin, 'admin')->getJson("/api/admin/applications?{$query}")->assertOk()->json('data.*.id');

    expect($ids('source='.ApplicationSource::WalkIn->value))->toBe([$walkIn->id])
        ->and($ids("governorate_id={$basra->id}"))->toBe([$walkIn->id])
        ->and($ids('needs_review=1'))->toBe([$waiting->id])
        ->and($ids('from=2027-03-05'))->toBe([$waiting->id, $walkIn->id])
        ->and($ids('to=2027-03-05'))->toBe([$old->id]);

    // A rejected application is closed, so its pending document no longer waits for anyone.
    ApplicationDocument::factory()->for(Application::factory()->submitted(ApplicationStatus::Rejected))->create();
    expect($ids('needs_review=1'))->toBe([$waiting->id]);
});

it('finds an application by its name or owner in any spelling, or its phone as people type it', function (string $search) {
    $admin = adminWith(['applications.view']);
    $application = Application::factory()->submitted()->create(['name' => 'شركة الأمين للتوصيل السريع', 'owner_name' => 'إبراهيم كفاح عبد الكريم', 'phone' => '+9647722222222']);
    Application::factory()->submitted()->create(['name' => 'مكتب ربيع بغداد', 'owner_name' => 'عبد الله معاوية', 'phone' => '+9647801234567']);

    $this->actingAs($admin, 'admin')->getJson('/api/admin/applications?search='.urlencode($search))
        ->assertOk()
        ->assertJsonPath('data.*.id', [$application->id]);
})->with([
    'name without the hamza' => ['الامين'],
    'name with a ha for the ta marbuta' => ['شركه الأمين'],
    'owner' => ['ابراهيم كفاح'],
    'local phone' => ['0772 222 2222'],
]);

it('finds an application by its number', function () {
    $application = Application::factory()->submitted()->create();

    $ids = $this->actingAs(adminWith(['applications.view']), 'admin')->getJson("/api/admin/applications?search={$application->id}")
        ->assertOk()
        ->json('data.*.id');

    expect($ids)->toContain($application->id);
});

it('sorts and paginates', function () {
    foreach (['Bravo', 'Charlie', 'Alpha'] as $name) {
        Application::factory()->submitted()->create(['name' => $name]);
    }

    $this->actingAs(adminWith(['applications.view']), 'admin')->getJson('/api/admin/applications?sort=name&direction=asc&per_page=2')
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Alpha', 'Bravo'])
        ->assertJsonPath('meta.last_page', 2);
});

it('shows the checklist: every document asked of its type with what was uploaded and reviewed, and what is missing', function () {
    Storage::fake(DocumentFileService::DISK);
    $admin = adminWith(['applications.view']);
    $ids = DocumentType::factory()->create(['name' => 'Manager IDs', 'sort_order' => 1]);
    $lease = DocumentType::factory()->create(['name' => 'Lease', 'sort_order' => 2]);
    DocumentType::factory()->optional()->create(['name' => 'Price quote', 'sort_order' => 3]);
    DocumentType::factory()->forOffices()->create(['name' => 'Chamber card', 'sort_order' => 4]);
    $retired = DocumentType::factory()->inactive()->create(['name' => 'Old form', 'sort_order' => 5]);
    $application = Application::factory()->submitted()->create();
    $verified = ApplicationDocument::factory()->for($application)->for($ids)->verified()->create();
    $file = ApplicationDocumentFile::factory()->for($verified, 'document')->create(['original_name' => 'front.jpg', 'mime_type' => 'image/jpeg']);
    ApplicationDocument::factory()->for($application)->for($retired)->create();

    $response = $this->actingAs($admin, 'admin')->getJson("/api/admin/applications/{$application->id}")
        ->assertOk()
        ->assertJsonPath('data.documents.*.document_type.name', ['Manager IDs', 'Lease', 'Price quote', 'Old form'])
        ->assertJsonPath('data.documents.*.is_required', [true, true, false, false])
        ->assertJsonPath('data.documents.0.document.status', DocumentStatus::Verified->value)
        ->assertJsonPath('data.documents.0.document.reviewed_by.id', $verified->reviewed_by_admin_id)
        ->assertJsonPath('data.documents.0.document.files.0.name', 'front.jpg')
        ->assertJsonPath('data.documents.1.document', null)
        ->assertJsonPath('data.missing_documents', [['id' => $lease->id, 'name' => 'Lease']])
        ->assertJsonPath('data.pending_documents_count', 1)
        ->assertJsonPath('data.user.id', $application->user_id);

    expect($response->json('data.documents.0.document.files.0.url'))->toContain($file->path);
});

it('records an application brought in person, without an account, as submitted and missing its documents', function () {
    $admin = adminWith(['applications.create']);
    DocumentType::factory()->create(['name' => 'Lease']);

    $id = $this->actingAs($admin, 'admin')->postJson('/api/admin/applications', [...applicationDetails(), 'source' => ApplicationSource::WalkIn->value])
        ->assertCreated()
        ->assertJsonPath('message', 'Application created successfully.')
        ->assertJsonPath('data.status', ApplicationStatus::Incomplete->value)
        ->assertJsonPath('data.source', ApplicationSource::WalkIn->value)
        ->assertJsonPath('data.phone', '+9647701234567')
        ->assertJsonPath('data.user', null)
        ->assertJsonPath('data.created_by', ['id' => $admin->id, 'name' => $admin->name])
        ->assertJsonPath('data.missing_documents.0.name', 'Lease')
        ->json('data.id');

    expect(Application::find($id)->submitted_at)->not->toBeNull()
        ->and(Activity::where('subject_type', 'application')->where('subject_id', $id)->where('causer_type', 'admin')->where('causer_id', $admin->id)->pluck('description')->all())->toContain('application.created');
});

it('records an old paper file for an applicant account, but not for one that already has an application', function () {
    $admin = adminWith(['applications.create']);
    $user = User::factory()->create();
    $taken = Application::factory()->create()->user;

    $this->actingAs($admin, 'admin')->postJson('/api/admin/applications', [...applicationDetails(), 'source' => ApplicationSource::PaperFile->value, 'user_id' => $user->id])
        ->assertCreated()
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.source', ApplicationSource::PaperFile->value);

    $this->actingAs($admin, 'admin')->postJson('/api/admin/applications', [...applicationDetails(), 'source' => ApplicationSource::PaperFile->value, 'user_id' => $taken->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['user_id' => 'This applicant already has an application.']);
});

it('rejects missing or invalid details', function (array $overrides, array $errors) {
    $this->actingAs(adminWith(['applications.create']), 'admin')->postJson('/api/admin/applications', [...applicationDetails(), 'source' => ApplicationSource::WalkIn->value, ...$overrides])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errors);
})->with([
    'no name' => [['name' => ''], ['name']],
    'unknown type' => [['type' => 3], ['type']],
    'a foreign phone' => [['phone' => '+447700900123'], ['phone' => 'Enter an Iraqi mobile number, such as 07701234567.']],
    'an unknown governorate' => [['governorate_id' => 999], ['governorate_id']],
    'a point outside Iraq' => [['latitude' => 41.0, 'longitude' => 28.9], ['latitude' => 'The location must be inside Iraq.']],
    'half a point' => [['longitude' => null], ['longitude']],
    'the portal as source' => [['source' => ApplicationSource::Portal->value], ['source']],
]);

it('updates the details, and works the status out again when the type changes', function () {
    $admin = adminWith(['applications.edit']);
    DocumentType::factory()->forCompanies()->create(['name' => 'Articles of association']);
    $application = Application::factory()->submitted(ApplicationStatus::Incomplete)->create();

    $this->actingAs($admin, 'admin')->putJson("/api/admin/applications/{$application->id}", ['name' => 'مكتب الأمين', 'type' => ApplicantType::Office->value])
        ->assertOk()
        ->assertJsonPath('message', 'Application updated successfully.')
        ->assertJsonPath('data.name', 'مكتب الأمين')
        ->assertJsonPath('data.status', ApplicationStatus::Complete->value)
        ->assertJsonPath('data.documents', []);
});

it('links the account of an applicant who signed up after applying in person', function () {
    $admin = adminWith(['applications.edit']);
    $application = Application::factory()->walkIn()->create();
    $user = User::factory()->create();

    $this->actingAs($admin, 'admin')->putJson("/api/admin/applications/{$application->id}", ['user_id' => $user->id])
        ->assertOk()
        ->assertJsonPath('data.user.id', $user->id);
});

it('deletes an application with its documents and their files', function () {
    Storage::fake(DocumentFileService::DISK);
    $admin = adminWith(['applications.delete']);
    $application = Application::factory()->submitted()->create();
    $document = ApplicationDocument::factory()->for($application)->create();
    $file = ApplicationDocumentFile::factory()->for($document, 'document')->create(['path' => "applications/{$application->id}/{$document->id}/page.pdf"]);
    Storage::disk(DocumentFileService::DISK)->put($file->path, '%PDF-1.4');

    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/applications/{$application->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Application deleted successfully.');

    expect(Application::find($application->id))->toBeNull()
        ->and(ApplicationDocument::find($document->id))->toBeNull()
        ->and(ApplicationDocumentFile::find($file->id))->toBeNull();
    Storage::disk(DocumentFileService::DISK)->assertMissing($file->path);
});

it('returns 404 for an unknown application', function () {
    $this->actingAs(adminWith(['applications.view']), 'admin')->getJson('/api/admin/applications/999')
        ->assertNotFound()
        ->assertJsonPath('message', 'Application not found.');
});

it('requires the matching permission for each action', function (string $method, string $uri) {
    Application::factory()->submitted()->create();

    $this->actingAs(adminWith(), 'admin')->json($method, $uri)->assertForbidden();
})->with([
    'index' => ['GET', '/api/admin/applications'],
    'store' => ['POST', '/api/admin/applications'],
    'show' => ['GET', '/api/admin/applications/1'],
    'update' => ['PUT', '/api/admin/applications/1'],
    'destroy' => ['DELETE', '/api/admin/applications/1'],
]);

it('requires a signed-in admin', function () {
    $this->getJson('/api/admin/applications')
        ->assertUnauthorized()
        ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.', 'errors' => null]);
});
