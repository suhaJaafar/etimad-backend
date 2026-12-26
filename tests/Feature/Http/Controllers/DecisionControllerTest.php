<?php

use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentType;
use App\Notifications\ApplicationApproved;
use App\Notifications\ApplicationRejected;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->lease = DocumentType::factory()->create(['name' => 'Lease']);
});

/**
 * An application at this stage whose only required document is verified.
 */
function inspectedApplication(ApplicationStatusEnum $status = ApplicationStatusEnum::Inspected): Application
{
    $application = Application::factory()->submitted($status)->create();
    ApplicationDocument::factory()->for($application)->verified()->create(['document_type_id' => DocumentType::sole()->id]);

    return $application;
}

it('sends an inspected application to the approver', function () {
    $application = inspectedApplication();

    $this->actingAs(adminWith(['applications.review']), 'admin')->postJson("/api/admin/applications/{$application->id}/send-for-decision")
        ->assertOk()
        ->assertJsonPath('message', 'Application sent for the decision.')
        ->assertJsonPath('data.status', ApplicationStatusEnum::AwaitingDecision->value);
});

it('sends only an inspected application whose documents are all still verified', function () {
    $this->actingAs(adminWith(['applications.review']), 'admin')->postJson('/api/admin/applications/'.inspectedApplication(ApplicationStatusEnum::AwaitingInspection)->id.'/send-for-decision')
        ->assertConflict()
        ->assertJsonPath('message', 'Only an inspected application can be sent for the decision.');

    $application = inspectedApplication();
    $application->documents()->update(['status' => DocumentStatusEnum::Expired]);

    $this->actingAs(adminWith(['applications.review']), 'admin')->postJson("/api/admin/applications/{$application->id}/send-for-decision")
        ->assertConflict()
        ->assertJsonPath('message', 'A required document is not verified any more. Sort it out before sending the application for the decision.');
});

it('approves the application and tells the applicant', function () {
    Notification::fake();
    $approver = adminWith(['applications.decide']);
    $application = inspectedApplication(ApplicationStatusEnum::AwaitingDecision);

    $this->actingAs($approver, 'admin')->postJson("/api/admin/applications/{$application->id}/decision", ['decision' => 'approved'])
        ->assertOk()
        ->assertJsonPath('message', 'Application approved.')
        ->assertJsonPath('data.status', ApplicationStatusEnum::Approved->value)
        ->assertJsonPath('data.decision.approved', true)
        ->assertJsonPath('data.decision.decided_by.id', $approver->id)
        ->assertJsonPath('data.decision.note', null);

    Notification::assertSentTo($application->user, ApplicationApproved::class);
});

it('rejects the application with the reason, which the applicant reads, and closes it', function () {
    Notification::fake();
    $application = inspectedApplication(ApplicationStatusEnum::AwaitingDecision);
    $decide = fn (array $payload) => $this->actingAs(adminWith(['applications.decide']), 'admin')->postJson("/api/admin/applications/{$application->id}/decision", $payload);

    $decide(['decision' => 'rejected'])->assertUnprocessable()->assertJsonValidationErrors(['note' => 'Say why the application is rejected.']);
    $decide(['decision' => 'maybe'])->assertUnprocessable()->assertJsonValidationErrors(['decision']);

    $decide(['decision' => 'rejected', 'note' => 'The office is not at the registered address.'])
        ->assertOk()
        ->assertJsonPath('message', 'Application rejected.')
        ->assertJsonPath('data.status', ApplicationStatusEnum::Rejected->value);

    Notification::assertSentTo($application->user, ApplicationRejected::class, fn (ApplicationRejected $notification) => $notification->toDatabase($application->user)['body'] === "{$application->name} was not approved: The office is not at the registered address.");

    $this->actingAs($application->user, 'user')->getJson('/api/user/my/application')
        ->assertJsonPath('decision.approved', false)
        ->assertJsonPath('decision.note', 'The office is not at the registered address.')
        ->assertJsonMissingPath('decision.decided_by');
    $this->actingAs($application->user, 'user')->postJson('/api/user/my/application/documents', ['document_type_id' => $this->lease->id, 'files' => [scan()]])
        ->assertConflict()
        ->assertJsonPath('message', 'This application was rejected, so its documents can\'t change.');
    $document = $application->documents()->sole();
    $this->actingAs(adminWith(['applications.review']), 'admin')->postJson("/api/admin/applications/{$application->id}/documents/{$document->id}/reject", ['reason' => 1])
        ->assertConflict();
});

it('approves only an application waiting for the decision, with its documents still verified', function () {
    $approver = adminWith(['applications.decide']);

    $this->actingAs($approver, 'admin')->postJson('/api/admin/applications/'.inspectedApplication()->id.'/decision', ['decision' => 'approved'])
        ->assertConflict()
        ->assertJsonPath('message', 'Only an application waiting for the decision can be approved or rejected.');

    $application = inspectedApplication(ApplicationStatusEnum::AwaitingDecision);
    $application->documents()->update(['status' => DocumentStatusEnum::Rejected]);

    $this->actingAs($approver, 'admin')->postJson("/api/admin/applications/{$application->id}/decision", ['decision' => 'approved'])
        ->assertConflict()
        ->assertJsonPath('message', 'A required document is not verified any more, so the application can\'t be approved yet.');
    $this->actingAs($approver, 'admin')->postJson("/api/admin/applications/{$application->id}/decision", ['decision' => 'rejected', 'note' => 'The lease was forged.'])
        ->assertOk();
});

it('leaves the sending to the officers and the decision to the approvers', function () {
    $application = inspectedApplication();

    $this->actingAs(adminWith(['applications.decide']), 'admin')->postJson("/api/admin/applications/{$application->id}/send-for-decision")->assertForbidden();

    $application->update(['status' => ApplicationStatusEnum::AwaitingDecision]);
    $this->actingAs(adminWith(['applications.review']), 'admin')->postJson("/api/admin/applications/{$application->id}/decision", ['decision' => 'approved'])->assertForbidden();
});

it('keeps the documents of an approved application renewable, but expires none of a rejected one', function () {
    $this->lease->update(['has_expiry' => true]);
    $approved = inspectedApplication(ApplicationStatusEnum::Approved);
    $rejected = inspectedApplication(ApplicationStatusEnum::Rejected);
    ApplicationDocument::query()->update(['expires_on' => now()->subDay()->toDateString()]);

    $this->artisan('documents:expire')->assertSuccessful();

    expect($approved->documents()->sole()->status)->toBe(DocumentStatusEnum::Expired->value)
        ->and($approved->fresh()->status)->toBe(ApplicationStatusEnum::Approved->value)
        ->and($rejected->documents()->sole()->status)->toBe(DocumentStatusEnum::Verified->value);
});
