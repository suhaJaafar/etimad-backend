<?php

use App\ApplicationStatusEnum;
use App\Models\Application;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Notifications\InspectionScheduled;
use App\Services\DocumentFileService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->travelTo('2027-03-01 08:00');
});

function photo(string $name = 'site.jpg'): UploadedFile
{
    return scan($name, 800, 'image/jpeg');
}

it('schedules the visit of a complete application, read in Baghdad time, and tells the applicant', function () {
    Notification::fake();
    $officer = adminWith(['inspections.schedule']);
    $inspector = adminWith(['inspections.report']);
    $application = Application::factory()->submitted(ApplicationStatusEnum::Complete)->create();

    $this->actingAs($officer, 'admin')->postJson("/api/admin/applications/{$application->id}/inspection", [
        'inspector_id' => $inspector->id,
        'scheduled_at' => '2027-03-04 10:00',
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Inspection scheduled successfully.')
        ->assertJsonPath('data.status', ApplicationStatusEnum::AwaitingInspection->value)
        ->assertJsonPath('data.inspection.inspector.id', $inspector->id)
        ->assertJsonPath('data.inspection.scheduled_by.id', $officer->id)
        ->assertJsonPath('data.inspection.is_reported', false);

    expect(Inspection::sole()->scheduled_at)->toBe('2027-03-04 07:00:00')
        ->and($application->fresh()->status_changed_at)->toBe('2027-03-01 08:00:00');
    Notification::assertSentTo($application->user, InspectionScheduled::class, fn (InspectionScheduled $notification) => str_contains($notification->toDatabase($application->user)['body'], 'on 2027-03-04 at 10:00'));
});

it('keeps the offset a time is sent with', function () {
    $application = Application::factory()->submitted(ApplicationStatusEnum::Complete)->create();

    $this->actingAs(adminWith(['inspections.schedule']), 'admin')->postJson("/api/admin/applications/{$application->id}/inspection", [
        'inspector_id' => adminWith(['inspections.report'])->id,
        'scheduled_at' => '2027-03-04T10:00:00+00:00',
    ])->assertCreated();

    expect(Inspection::sole()->scheduled_at)->toBe('2027-03-04 10:00:00');
});

it('refuses a visit in the past, or by someone who can\'t inspect', function (callable $payload, array $errors) {
    $application = Application::factory()->submitted(ApplicationStatusEnum::Complete)->create();

    $this->actingAs(adminWith(['inspections.schedule']), 'admin')->postJson("/api/admin/applications/{$application->id}/inspection", $payload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errors);
})->with([
    'nothing' => [fn () => [], ['inspector_id', 'scheduled_at']],
    'earlier today in Baghdad' => [fn () => ['inspector_id' => adminWith(['inspections.report'])->id, 'scheduled_at' => '2027-03-01 10:59'], ['scheduled_at' => 'Choose a time in the future.']],
    'not a time' => [fn () => ['inspector_id' => adminWith(['inspections.report'])->id, 'scheduled_at' => 'next week'], ['scheduled_at']],
    'an officer' => [fn () => ['inspector_id' => adminWith(['applications.review'])->id, 'scheduled_at' => '2027-03-04 10:00'], ['inspector_id' => 'Choose a staff member who can inspect.']],
    'a deactivated inspector' => [fn () => ['inspector_id' => tap(adminWith(['inspections.report']))->update(['is_active' => false])->id, 'scheduled_at' => '2027-03-04 10:00'], ['inspector_id']],
]);

it('schedules only a complete application, once', function (ApplicationStatusEnum $status) {
    $application = Application::factory()->submitted($status)->create();

    $this->actingAs(adminWith(['inspections.schedule']), 'admin')->postJson("/api/admin/applications/{$application->id}/inspection", [
        'inspector_id' => adminWith(['inspections.report'])->id,
        'scheduled_at' => '2027-03-04 10:00',
    ])
        ->assertConflict()
        ->assertJsonPath('message', 'Only a complete application can be scheduled for an inspection.');
})->with([ApplicationStatusEnum::UnderReview, ApplicationStatusEnum::Incomplete, ApplicationStatusEnum::AwaitingInspection]);

it('moves the visit and tells the applicant, or gives it to another inspector quietly', function () {
    Notification::fake();
    $inspection = Inspection::factory()->create(['scheduled_at' => '2027-03-04 07:00']);
    $other = adminWith(['inspections.report']);
    $reschedule = fn (array $payload) => $this->actingAs(adminWith(['inspections.schedule']), 'admin')->putJson("/api/admin/applications/{$inspection->application_id}/inspection", $payload);

    $reschedule(['inspector_id' => $other->id])->assertOk()->assertJsonPath('data.inspection.inspector.id', $other->id);
    Notification::assertNothingSent();

    $reschedule(['scheduled_at' => '2027-03-06 12:30'])->assertOk()->assertJsonPath('message', 'Inspection updated successfully.');
    expect($inspection->fresh()->scheduled_at)->toBe('2027-03-06 09:30:00');
    Notification::assertSentTo($inspection->application->user, InspectionScheduled::class);

    $reschedule([])->assertUnprocessable()->assertJsonValidationErrors(['scheduled_at' => 'Enter a new time or choose another inspector.']);
});

it('keeps a reported visit as it was', function () {
    $inspection = Inspection::factory()->reported()->create();

    $this->actingAs(adminWith(['inspections.schedule']), 'admin')->putJson("/api/admin/applications/{$inspection->application_id}/inspection", ['scheduled_at' => '2027-03-06 12:30'])
        ->assertConflict();
});

it('takes the inspector\'s photos privately, a few at a time, up to the limit of a visit', function () {
    Storage::fake(DocumentFileService::DISK);
    config(['etimad.inspection_max_photos' => 6]);
    $inspection = Inspection::factory()->create();
    $upload = fn (array $photos) => $this->actingAs($inspection->inspector->givePermissionTo('inspections.report'), 'admin')
        ->postJson("/api/admin/applications/{$inspection->application_id}/inspection/photos", ['photos' => $photos]);

    $upload([photo('front.jpg'), photo('sign.jpg'), photo('desk.jpg'), photo('room.jpg')])
        ->assertCreated()
        ->assertJsonPath('message', 'Photos uploaded successfully.')
        ->assertJsonPath('data.inspection.photos.*.name', ['front.jpg', 'sign.jpg', 'desk.jpg', 'room.jpg'])
        ->assertJsonPath('data.inspection.max_photos', 6);
    $upload([photo(), photo(), photo()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photos' => 'A visit holds at most 6 photos. Remove one before adding more.']);

    expect(InspectionPhoto::first()->path)->toStartWith("applications/{$inspection->application_id}/inspection/");
    InspectionPhoto::all()->each(fn (InspectionPhoto $photo) => Storage::disk(DocumentFileService::DISK)->assertExists($photo->path));
});

it('takes only photos, five at a time', function (callable $photos, array $errors) {
    $inspection = Inspection::factory()->create();
    $inspector = $inspection->inspector->givePermissionTo('inspections.report');

    $this->actingAs($inspector, 'admin')->postJson("/api/admin/applications/{$inspection->application_id}/inspection/photos", ['photos' => $photos()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errors);
})->with([
    'a PDF' => [fn () => [scan('report.pdf')], ['photos.0']],
    'six at once' => [fn () => array_map(fn () => photo(), range(1, 6)), ['photos' => 'Upload at most 5 files at a time.']],
]);

it('lets only the assigned inspector, or the Super Admin, work on the report', function () {
    Storage::fake(DocumentFileService::DISK);
    $inspection = Inspection::factory()->create();

    $this->actingAs(adminWith(['inspections.report']), 'admin')->postJson("/api/admin/applications/{$inspection->application_id}/inspection/photos", ['photos' => [photo()]])
        ->assertForbidden()
        ->assertJsonPath('message', 'Only the inspector assigned to this visit can do this.');
    $this->actingAs(adminWith(['applications.view']), 'admin')->postJson("/api/admin/applications/{$inspection->application_id}/inspection/photos", ['photos' => [photo()]])
        ->assertForbidden();
    $this->actingAs(adminWith(locked: true), 'admin')->postJson("/api/admin/applications/{$inspection->application_id}/inspection/photos", ['photos' => [photo()]])
        ->assertCreated();
});

it('removes a photo taken by mistake', function () {
    Storage::fake(DocumentFileService::DISK);
    $inspection = Inspection::factory()->create();
    $inspector = $inspection->inspector->givePermissionTo('inspections.report');
    $this->actingAs($inspector, 'admin')->postJson("/api/admin/applications/{$inspection->application_id}/inspection/photos", ['photos' => [photo('blurred.jpg'), photo('sharp.jpg')]]);
    $blurred = InspectionPhoto::firstWhere('original_name', 'blurred.jpg');

    $this->actingAs($inspector, 'admin')->deleteJson("/api/admin/applications/{$inspection->application_id}/inspection/photos/{$blurred->id}")
        ->assertOk()
        ->assertJsonPath('data.inspection.photos.*.name', ['sharp.jpg']);
    Storage::disk(DocumentFileService::DISK)->assertMissing($blurred->path);

    $elsewhere = InspectionPhoto::factory()->create();
    $this->actingAs($inspector, 'admin')->deleteJson("/api/admin/applications/{$inspection->application_id}/inspection/photos/{$elsewhere->id}")
        ->assertNotFound()
        ->assertJsonPath('message', 'Photo not found.');
});

it('files the report with the photos, after which the visit can\'t change', function () {
    Storage::fake(DocumentFileService::DISK);
    $inspection = Inspection::factory()->create();
    $inspector = $inspection->inspector->givePermissionTo('inspections.report');
    $report = fn () => $this->actingAs($inspector, 'admin')->postJson("/api/admin/applications/{$inspection->application_id}/inspection/report", ['recommended' => false, 'notes' => 'No sign at the door.']);

    $report()->assertUnprocessable()->assertJsonValidationErrors(['photos' => 'Upload the photos of the visit before filing the report.']);

    InspectionPhoto::factory()->for($inspection)->create();
    $report()
        ->assertOk()
        ->assertJsonPath('message', 'Inspection report filed.')
        ->assertJsonPath('data.status', ApplicationStatusEnum::Inspected->value)
        ->assertJsonPath('data.inspection.recommended', false)
        ->assertJsonPath('data.inspection.notes', 'No sign at the door.')
        ->assertJsonPath('data.inspection.is_reported', true);

    $report()->assertConflict()->assertJsonPath('message', 'The inspection report was filed, so it can\'t change.');
    $this->actingAs($inspector, 'admin')->postJson("/api/admin/applications/{$inspection->application_id}/inspection/photos", ['photos' => [photo()]])->assertConflict();
});

it('answers 404 for an application without an inspection', function () {
    $application = Application::factory()->submitted(ApplicationStatusEnum::Complete)->create();

    $this->actingAs(adminWith(['inspections.report']), 'admin')->postJson("/api/admin/applications/{$application->id}/inspection/report", ['recommended' => true])
        ->assertNotFound()
        ->assertJsonPath('message', 'No inspection is scheduled for this application.');
});

it('lists the visits in date order, by inspector, still to do or filed, and by Baghdad day', function () {
    $inspector = adminWith(['inspections.view', 'inspections.report']);
    $late = Inspection::factory()->create(['scheduled_at' => '2027-03-05 20:30', 'inspector_admin_id' => $inspector->id]); // 23:30 on the 5th in Baghdad
    $early = Inspection::factory()->create(['scheduled_at' => '2027-03-05 21:30']); // 00:30 on the 6th in Baghdad
    $done = Inspection::factory()->reported()->create(['inspector_admin_id' => $inspector->id]);
    InspectionPhoto::factory()->count(2)->for($done)->create();
    $ids = fn (string $query) => $this->actingAs($inspector, 'admin')->getJson("/api/admin/inspections?{$query}")->assertOk()->json('data.*.id');

    expect($ids(''))->toBe([$done->id, $late->id, $early->id])
        ->and($ids('mine=1'))->toBe([$done->id, $late->id])
        ->and($ids("inspector_id={$early->inspector_admin_id}"))->toBe([$early->id])
        ->and($ids('reported=1'))->toBe([$done->id])
        ->and($ids('reported=0'))->toBe([$late->id, $early->id])
        ->and($ids('from=2027-03-06'))->toBe([$early->id])
        ->and($ids('from=2027-03-05&to=2027-03-05'))->toBe([$late->id]);

    $this->actingAs($inspector, 'admin')->getJson('/api/admin/inspections?reported=1')
        ->assertJsonPath('data.0.photos_count', 2)
        ->assertJsonPath('data.0.application.id', $done->application_id)
        ->assertJsonPath('data.0.application.governorate.id', $done->application->governorate_id);
});

it('lists who a visit can be given to: the active staff who can inspect and the Super Admin, by name', function () {
    $inspector = tap(adminWith(['inspections.report']))->update(['name' => 'Zaid']);
    $superAdmin = tap(adminWith(locked: true))->update(['name' => 'Ahmed']);
    tap(adminWith(['inspections.report']))->update(['is_active' => false]);
    tap(adminWith(locked: true))->update(['is_active' => false]);

    $this->actingAs(adminWith(['inspections.schedule']), 'admin')->getJson('/api/admin/inspectors')
        ->assertOk()
        ->assertExactJson(['data' => [
            ['id' => $superAdmin->id, 'name' => 'Ahmed'],
            ['id' => $inspector->id, 'name' => 'Zaid'],
        ]]);
});

it('needs the right permission for each part of the inspection', function (string $method, string $uri, string $permission) {
    $inspection = Inspection::factory()->create();
    $uri = str_replace('{id}', (string) $inspection->application_id, $uri);
    $everythingElse = array_values(array_diff(['inspections.view', 'inspections.schedule', 'inspections.report'], [$permission]));

    $this->actingAs(adminWith($everythingElse), 'admin')->json($method, $uri)->assertForbidden();
})->with([
    'list' => ['GET', '/api/admin/inspections', 'inspections.view'],
    'inspectors' => ['GET', '/api/admin/inspectors', 'inspections.schedule'],
    'schedule' => ['POST', '/api/admin/applications/{id}/inspection', 'inspections.schedule'],
    'reschedule' => ['PUT', '/api/admin/applications/{id}/inspection', 'inspections.schedule'],
    'photos' => ['POST', '/api/admin/applications/{id}/inspection/photos', 'inspections.report'],
    'report' => ['POST', '/api/admin/applications/{id}/inspection/report', 'inspections.report'],
]);

it('shows the applicant when the visit is, but nothing of the report', function () {
    $inspection = Inspection::factory()->reported(recommended: false)->create();
    InspectionPhoto::factory()->for($inspection)->create();

    $this->actingAs($inspection->application->user, 'user')->getJson('/api/user/my/application')
        ->assertOk()
        ->assertJsonPath('inspection.scheduled_at', Date::parse($inspection->scheduled_at)->toJSON())
        ->assertJsonPath('inspection.is_reported', true)
        ->assertJsonMissingPath('inspection.recommended')
        ->assertJsonMissingPath('inspection.notes')
        ->assertJsonMissingPath('inspection.photos')
        ->assertJsonMissingPath('inspection.inspector')
        ->assertJsonMissingPath('late')
        ->assertJsonMissingPath('problems');
});
