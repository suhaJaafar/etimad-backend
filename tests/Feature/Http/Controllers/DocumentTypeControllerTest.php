<?php

use App\ApplicantTypeEnum;
use App\ApplicationStatusEnum;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentType;
use App\Models\User;
use App\Notifications\ApplicationCompleted;
use App\Notifications\DocumentRequired;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('lists the catalogue in display order with how many documents were uploaded as each', function () {
    $admin = adminWith(['document_types.view']);
    $lease = DocumentType::factory()->create(['name' => 'Lease contract', 'sort_order' => 2]);
    DocumentType::factory()->create(['name' => 'Manager IDs', 'sort_order' => 1]);
    DocumentType::factory()->forCompanies()->inactive()->create(['name' => 'Articles', 'sort_order' => 3]);
    ApplicationDocument::factory()->count(2)->for($lease)->create();

    $this->actingAs($admin, 'admin')->getJson('/api/admin/document-types')
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Manager IDs', 'Lease contract', 'Articles'])
        ->assertJsonPath('data.1.documents_count', 2)
        ->assertJsonPath('data.2.applies_to', ApplicantTypeEnum::Company->value)
        ->assertJsonPath('data.2.is_active', false);
});

it('lists what a company or an office is asked for', function () {
    $admin = adminWith(['document_types.view']);
    DocumentType::factory()->create(['name' => 'Both']);
    DocumentType::factory()->forCompanies()->create(['name' => 'Companies only']);
    DocumentType::factory()->forOffices()->create(['name' => 'Offices only']);

    $this->actingAs($admin, 'admin')->getJson('/api/admin/document-types?type='.ApplicantTypeEnum::Office->value)
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Both', 'Offices only']);
});

it('shows applicants only the active documents asked of their type', function () {
    DocumentType::factory()->create(['name' => 'Both']);
    DocumentType::factory()->forCompanies()->create(['name' => 'Companies only']);
    DocumentType::factory()->forOffices()->create(['name' => 'Offices only']);
    DocumentType::factory()->inactive()->create(['name' => 'Retired']);

    $this->actingAs(User::factory()->create(), 'user')->getJson('/api/user/document-types?type='.ApplicantTypeEnum::Company->value)
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Both', 'Companies only'])
        ->assertJsonMissingPath('data.0.documents_count');
});

it('adds a document to the catalogue', function () {
    $admin = adminWith(['document_types.create']);

    $id = $this->actingAs($admin, 'admin')->postJson('/api/admin/document-types', [
        'name' => 'عرض سعر',
        'description' => 'كتاب عرض أسعار التوصيل لكل محافظة، موقّعاً ومختوماً.',
        'applies_to' => ApplicantTypeEnum::Office->value,
        'has_expiry' => true,
        'sort_order' => 7,
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Document type created successfully.')
        ->assertJsonPath('data.applies_to', ApplicantTypeEnum::Office->value)
        ->assertJsonPath('data.is_required', true)
        ->assertJsonPath('data.has_expiry', true)
        ->assertJsonPath('data.is_active', true)
        ->json('data.id');

    expect(DocumentType::find($id))->name->toBe('عرض سعر')->sort_order->toBe(7);
});

it('rejects a nameless or duplicate document, or an unknown applicant type', function (array $payload, string $field) {
    DocumentType::factory()->create(['name' => 'Lease contract']);

    $this->actingAs(adminWith(['document_types.create']), 'admin')->postJson('/api/admin/document-types', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'no name' => [[], 'name'],
    'duplicate name' => [['name' => 'Lease contract'], 'name'],
    'unknown applicant type' => [['name' => 'Receipt', 'applies_to' => 3], 'applies_to'],
]);

it('asks the submitted applications of its type for a new required document, and tells their applicants', function () {
    Notification::fake();
    $admin = adminWith(['document_types.create']);
    $company = Application::factory()->submitted(ApplicationStatusEnum::Complete)->create();
    $office = Application::factory()->office()->submitted(ApplicationStatusEnum::Complete)->create();
    $draft = Application::factory()->create();

    $this->actingAs($admin, 'admin')->postJson('/api/admin/document-types', ['name' => 'Price quote', 'applies_to' => ApplicantTypeEnum::Company->value])
        ->assertCreated();

    expect($company->fresh()->status)->toBe(ApplicationStatusEnum::Incomplete->value)
        ->and($office->fresh()->status)->toBe(ApplicationStatusEnum::Complete->value)
        ->and($draft->fresh()->status)->toBe(ApplicationStatusEnum::Draft->value);

    Notification::assertSentTo($company->user, DocumentRequired::class, fn (DocumentRequired $notification) => $notification->documentType->name === 'Price quote');
    Notification::assertNotSentTo([$office->user, $draft->user], DocumentRequired::class);
});

it('completes the applications that only missed a document the staff stop asking for', function () {
    Notification::fake();
    $admin = adminWith(['document_types.edit']);
    $quote = DocumentType::factory()->create();
    $application = Application::factory()->submitted(ApplicationStatusEnum::Incomplete)->create();

    $this->actingAs($admin, 'admin')->putJson("/api/admin/document-types/{$quote->id}", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('message', 'Document type updated successfully.')
        ->assertJsonPath('data.is_active', false);

    expect($application->fresh()->status)->toBe(ApplicationStatusEnum::Complete->value);
    Notification::assertSentTo($application->user, ApplicationCompleted::class);
});

it('deletes a document nobody uploaded, and keeps one with uploads', function () {
    $admin = adminWith(['document_types.delete']);
    $unused = DocumentType::factory()->create();
    $used = DocumentType::factory()->create();
    ApplicationDocument::factory()->for($used)->create();

    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/document-types/{$unused->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Document type deleted successfully.');

    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/document-types/{$used->id}")
        ->assertConflict()
        ->assertJsonPath('message', 'Documents were uploaded as this type. Deactivate it instead.');

    expect(DocumentType::find($unused->id))->toBeNull()
        ->and(DocumentType::find($used->id))->not->toBeNull();
});

it('returns 404 for an unknown document type', function () {
    $this->actingAs(adminWith(['document_types.view']), 'admin')->getJson('/api/admin/document-types/999')
        ->assertNotFound()
        ->assertJsonPath('message', 'Document type not found.');
});

it('requires the matching permission for each action', function (string $method, string $uri) {
    DocumentType::factory()->create();

    $this->actingAs(adminWith(), 'admin')->json($method, $uri)->assertForbidden();
})->with([
    'index' => ['GET', '/api/admin/document-types'],
    'store' => ['POST', '/api/admin/document-types'],
    'show' => ['GET', '/api/admin/document-types/1'],
    'update' => ['PUT', '/api/admin/document-types/1'],
    'destroy' => ['DELETE', '/api/admin/document-types/1'],
]);

it('requires a signed-in account', function () {
    $this->getJson('/api/admin/document-types')->assertUnauthorized();
    $this->getJson('/api/user/document-types')->assertUnauthorized();
});
