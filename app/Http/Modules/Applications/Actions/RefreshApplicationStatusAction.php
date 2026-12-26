<?php

namespace App\Http\Modules\Applications\Actions;

use App\ApplicationStatusEnum;
use App\Models\Application;
use App\Models\DocumentType;
use App\Notifications\ApplicationCompleted;
use Illuminate\Support\Collection;

class RefreshApplicationStatusAction
{
    /**
     * Work the status out again from the documents after they changed, and tell the applicant when the application
     * becomes complete. A draft keeps its status until the applicant submits it.
     *
     * @param  Collection<int, DocumentType>|null  $documentTypes  the catalogue, when the caller already read it
     */
    public function execute(Application $application, ?Collection $documentTypes = null): Application
    {
        if (! ApplicationStatusEnum::from((int) $application->status)->followsDocuments()) {
            return $application;
        }

        $before = (int) $application->getOriginal('status');

        $application->load('documents');
        $application->status = $application->withCatalog($documentTypes ?? DocumentType::query()->ordered()->get())->checklist()->status();
        $application->save();

        if ((int) $application->status === ApplicationStatusEnum::Complete->value && $before !== ApplicationStatusEnum::Complete->value) {
            $application->loadMissing('user')->user?->notify(new ApplicationCompleted($application));
        }

        return $application;
    }
}
