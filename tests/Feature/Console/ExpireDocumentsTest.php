<?php

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentType;

it('expires the verified documents past their date, makes their applications incomplete and tells the applicants', function () {
    $this->travelTo('2027-06-01 03:00');
    $license = DocumentType::factory()->expiring()->create(['name' => 'License']);
    $application = Application::factory()->submitted(ApplicationStatus::Complete)->create();
    $expired = ApplicationDocument::factory()->for($application)->for($license)->verified('2027-05-31')->create();
    $lastDay = ApplicationDocument::factory()->for(Application::factory()->submitted(ApplicationStatus::Complete))->for($license)->verified('2027-06-01')->create();
    $noLongerExpiring = ApplicationDocument::factory()->for(Application::factory()->submitted(ApplicationStatus::Complete))->verified('2027-01-01')->create();

    $this->artisan('documents:expire')
        ->expectsOutput('1 document(s) expired.')
        ->assertSuccessful();

    expect($expired->fresh()->status)->toBe(DocumentStatus::Expired)
        ->and($application->fresh()->status)->toBe(ApplicationStatus::Incomplete)
        ->and($lastDay->fresh()->status)->toBe(DocumentStatus::Verified)
        ->and($noLongerExpiring->fresh()->status)->toBe(DocumentStatus::Verified);

    $notification = $application->user->notifications()->sole();

    expect($notification->type)->toBe('document_expired')
        ->and($notification->data['body'])->toBe('License expired on 2027-05-31. Upload a valid one to keep your application complete.')
        ->and($notification->data['data'])->toBe(['type' => 'document_expired', 'application_id' => $application->id, 'document_id' => $expired->id]);
});
