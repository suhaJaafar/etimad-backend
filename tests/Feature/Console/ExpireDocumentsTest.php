<?php

use App\ApplicationStatusEnum;
use App\DocumentStatusEnum;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentType;

it('expires the verified documents past their date, makes their applications incomplete and tells the applicants', function () {
    $this->travelTo('2027-06-01 03:00');
    $license = DocumentType::factory()->expiring()->create(['name' => 'License']);
    $application = Application::factory()->submitted(ApplicationStatusEnum::Complete)->create();
    $expired = ApplicationDocument::factory()->for($application)->for($license)->verified('2027-05-31')->create();
    $lastDay = ApplicationDocument::factory()->for(Application::factory()->submitted(ApplicationStatusEnum::Complete))->for($license)->verified('2027-06-01')->create();
    $noLongerExpiring = ApplicationDocument::factory()->for(Application::factory()->submitted(ApplicationStatusEnum::Complete))->verified('2027-01-01')->create();

    $this->artisan('documents:expire')
        ->expectsOutput('1 document(s) expired.')
        ->assertSuccessful();

    expect($expired->fresh()->status)->toBe(DocumentStatusEnum::Expired->value)
        ->and($application->fresh()->status)->toBe(ApplicationStatusEnum::Incomplete->value)
        ->and($lastDay->fresh()->status)->toBe(DocumentStatusEnum::Verified->value)
        ->and($noLongerExpiring->fresh()->status)->toBe(DocumentStatusEnum::Verified->value);

    $notification = $application->user->notifications()->sole();

    expect($notification->type)->toBe('document_expired')
        ->and($notification->data['body'])->toBe('License expired on 2027-05-31. Upload a valid one to keep your application complete.')
        ->and($notification->data['data'])->toBe(['type' => 'document_expired', 'application_id' => $application->id, 'document_id' => $expired->id]);
});
