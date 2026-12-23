<?php

namespace App\Domain\Applications\Actions;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\DocumentType;
use App\Notifications\ApplicationCompleted;
use Illuminate\Support\Collection;

class RefreshApplicationStatus
{
    /**
     * Work the status out again from the documents after they changed, and tell the applicant when the application
     * becomes complete. A draft keeps its status until the applicant submits it.
     *
     * @param  Collection<int, DocumentType>|null  $documentTypes  the catalogue, when the caller already read it
     */
    public function handle(Application $application, ?Collection $documentTypes = null): Application
    {
        if (! $application->status->followsDocuments()) {
            return $application;
        }

        $before = $application->getOriginal('status');

        $application->load('documents');
        $application->status = $application->withCatalog($documentTypes ?? DocumentType::query()->ordered()->get())->checklist()->status();
        $application->save();

        if ($application->status === ApplicationStatus::Complete && $before !== ApplicationStatus::Complete) {
            $application->loadMissing('user')->user?->notify(new ApplicationCompleted($application));
        }

        return $application;
    }
}
