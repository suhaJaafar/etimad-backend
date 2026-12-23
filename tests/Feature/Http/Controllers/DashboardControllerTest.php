<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentType;
use App\Models\Governorate;
use App\Models\Inspection;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->travelTo('2027-03-01 08:00');
    $this->manager = adminWith(['dashboard.view', 'applications.view']);
});

it('counts the applications in each status and of each type, for a type or a governorate', function () {
    $basra = Governorate::factory()->create();
    Application::factory()->create();
    Application::factory()->submitted(ApplicationStatus::Complete)->create(['governorate_id' => $basra->id]);
    Application::factory()->office()->submitted(ApplicationStatus::Approved)->create();
    Application::factory()->office()->submitted(ApplicationStatus::Approved)->create(['governorate_id' => $basra->id]);

    $this->actingAs($this->manager, 'admin')->getJson('/api/admin/dashboard')
        ->assertOk()
        ->assertJsonPath('data.total', 4)
        ->assertJsonPath('data.by_status', [1 => 1, 2 => 0, 3 => 0, 4 => 1, 5 => 0, 6 => 0, 7 => 0, 8 => 2, 9 => 0])
        ->assertJsonPath('data.by_type', [1 => 2, 2 => 2])
        ->assertJsonPath('data.late_after_days', 7);

    $this->actingAs($this->manager, 'admin')->getJson('/api/admin/dashboard?type=2')->assertJsonPath('data.total', 2);
    $this->actingAs($this->manager, 'admin')->getJson("/api/admin/dashboard?governorate_id={$basra->id}")
        ->assertJsonPath('data.total', 2)
        ->assertJsonPath('data.by_type', [1 => 1, 2 => 1]);
});

it('counts an application late once it has waited at a stage for the configured days', function () {
    Application::factory()->create();
    Application::factory()->submitted(ApplicationStatus::Incomplete)->create();
    ApplicationDocument::factory()->for(Application::factory()->submitted(ApplicationStatus::UnderReview))->create();
    Application::factory()->submitted(ApplicationStatus::Complete)->create();
    Application::factory()->submitted(ApplicationStatus::AwaitingDecision)->create();
    Application::factory()->submitted(ApplicationStatus::Approved)->create();
    $late = fn () => $this->actingAs($this->manager, 'admin')->getJson('/api/admin/dashboard')->assertOk()->json('data.late');

    $this->travel(7)->days();
    $this->travel(-1)->minutes();
    expect($late())->toBe(['total' => 0, 'reasons' => [
        'incomplete_too_long' => 0, 'review_too_long' => 0, 'complete_not_scheduled' => 0, 'inspection_overdue' => 0, 'decision_too_long' => 0,
    ]]);

    $this->travel(1)->minutes();
    expect($late())->toBe(['total' => 4, 'reasons' => [
        'incomplete_too_long' => 1, 'review_too_long' => 1, 'complete_not_scheduled' => 1, 'inspection_overdue' => 0, 'decision_too_long' => 1,
    ]]);

    config(['etimad.late_after_days' => 10]);
    expect($late()['total'])->toBe(0);
});

it('counts a visit overdue from the day after it, in Baghdad', function () {
    Inspection::factory()->create(['scheduled_at' => '2027-03-03 07:00']);
    Inspection::factory()->reported()->create(['scheduled_at' => '2027-03-03 07:00']);
    $overdue = fn () => $this->actingAs($this->manager, 'admin')->getJson('/api/admin/dashboard')->json('data.late.reasons.inspection_overdue');

    $this->travelTo('2027-03-03 20:59'); // 23:59 in Baghdad
    expect($overdue())->toBe(0);

    $this->travelTo('2027-03-03 21:00'); // midnight in Baghdad
    expect($overdue())->toBe(1);
});

it('counts the problems of the open applications: a rejected or expired document, a visit not recommended', function () {
    ApplicationDocument::factory()->rejected()->for(Application::factory()->submitted())->create();
    ApplicationDocument::factory()->expired()->for(Application::factory()->submitted(ApplicationStatus::Approved))->create();
    $both = Application::factory()->submitted()->create();
    ApplicationDocument::factory()->rejected()->for($both)->create();
    ApplicationDocument::factory()->expired()->for($both)->create();
    Inspection::factory()->reported(recommended: false)->create();
    Inspection::factory()->reported()->create();
    ApplicationDocument::factory()->rejected()->for(Application::factory())->create();
    ApplicationDocument::factory()->rejected()->for(Application::factory()->submitted(ApplicationStatus::Rejected))->create();

    $this->actingAs($this->manager, 'admin')->getJson('/api/admin/dashboard')
        ->assertJsonPath('data.problems', ['total' => 4, 'problems' => [
            'rejected_document' => 2, 'expired_document' => 2, 'inspection_not_recommended' => 1,
        ]]);
});

it('counts the open applications missing each required document', function () {
    $lease = DocumentType::factory()->create(['name' => 'Lease', 'sort_order' => 1]);
    $chamber = DocumentType::factory()->forOffices()->create(['name' => 'Chamber licence', 'sort_order' => 2]);
    DocumentType::factory()->create(['is_required' => false]);
    DocumentType::factory()->inactive()->create();
    Application::factory()->submitted()->create();
    $office = Application::factory()->office()->submitted()->create();
    ApplicationDocument::factory()->for($office)->create(['document_type_id' => $lease->id]);
    ApplicationDocument::factory()->rejected()->for(Application::factory()->office()->submitted())->create(['document_type_id' => $chamber->id]);
    Application::factory()->create();
    Application::factory()->submitted(ApplicationStatus::Rejected)->create();

    $this->actingAs($this->manager, 'admin')->getJson('/api/admin/dashboard')
        ->assertJsonPath('data.missing_documents.*.document_type.name', ['Lease', 'Chamber licence'])
        ->assertJsonPath('data.missing_documents.*.count', [2, 2]);
});

it('lists exactly the applications each number counts, each with its badges', function () {
    $lease = DocumentType::factory()->create();
    $incomplete = Application::factory()->submitted(ApplicationStatus::Incomplete)->create();
    $rejected = ApplicationDocument::factory()->rejected()->for(Application::factory()->submitted())->create(['document_type_id' => $lease->id])->application;
    ApplicationDocument::factory()->verified()->for(Application::factory()->submitted(ApplicationStatus::Complete))->create(['document_type_id' => $lease->id]);
    $this->travel(8)->days();
    $ids = fn (string $query) => $this->actingAs($this->manager, 'admin')->getJson("/api/admin/applications?{$query}")->assertOk()->json('data.*.id');

    expect($ids('late=any'))->toHaveCount(3)
        ->and($ids('late=incomplete_too_long'))->toBe([$rejected->id, $incomplete->id])
        ->and($ids('problem=any'))->toBe([$rejected->id])
        ->and($ids("missing_document_type_id={$lease->id}"))->toBe([$rejected->id, $incomplete->id]);

    $this->actingAs($this->manager, 'admin')->getJson('/api/admin/applications?problem=rejected_document')
        ->assertJsonPath('data.0.late', ['incomplete_too_long'])
        ->assertJsonPath('data.0.problems', ['rejected_document']);
    $this->actingAs($this->manager, 'admin')->getJson('/api/admin/applications?late=sometime')->assertUnprocessable()->assertJsonValidationErrors(['late']);
});

it('shows the numbers only to those allowed to see them', function () {
    $this->actingAs(adminWith(['applications.view']), 'admin')->getJson('/api/admin/dashboard')->assertForbidden();
});
