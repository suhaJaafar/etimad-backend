<?php

namespace App\Http\Modules\Applications\Actions;

use App\ApplicationSourceEnum;
use App\ApplicationStatusEnum;
use App\Http\Modules\Applications\DTOs\CreateApplicationData;
use App\Models\Admin;
use App\Models\Application;
use Illuminate\Database\Eloquent\Collection;

class CreateApplicationAction
{
    /**
     * Open an application. One the applicant starts online stays a draft until they submit it; one the staff record,
     * in person or from a paper file, counts as submitted at once and takes its status from its (still missing) documents.
     */
    public function execute(CreateApplicationData $data, ?Admin $staff = null): Application
    {
        $application = new Application([...$data->toArray(), 'created_by_admin_id' => $staff?->id]);

        if ($data->source === ApplicationSourceEnum::Portal) {
            $application->status = ApplicationStatusEnum::Draft->value;
        } else {
            $application->submitted_at = now();
            $application->status = $application->setRelation('documents', new Collection)->checklist()->status()->value;
        }

        $application->save();

        return $application;
    }
}
