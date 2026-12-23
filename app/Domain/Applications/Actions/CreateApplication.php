<?php

namespace App\Domain\Applications\Actions;

use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Models\Admin;
use App\Models\Application;
use Illuminate\Database\Eloquent\Collection;

class CreateApplication
{
    /**
     * Open an application. One the applicant starts online stays a draft until they submit it; one the staff record,
     * in person or from a paper file, counts as submitted at once and takes its status from its (still missing) documents.
     *
     * @param  array<string, mixed>  $data  the validated details, with user_id when an applicant account follows it
     */
    public function handle(array $data, ApplicationSource $source, ?Admin $staff = null): Application
    {
        $application = new Application([...$data, 'source' => $source, 'created_by_admin_id' => $staff?->id]);

        if ($source === ApplicationSource::Portal) {
            $application->status = ApplicationStatus::Draft;
        } else {
            $application->submitted_at = now();
            $application->status = $application->setRelation('documents', new Collection)->checklist()->status();
        }

        $application->save();

        return $application;
    }
}
