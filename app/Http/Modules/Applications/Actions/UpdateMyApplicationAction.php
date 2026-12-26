<?php

namespace App\Http\Modules\Applications\Actions;

use App\ApplicationStatusEnum;
use App\Http\Modules\Applications\DTOs\UpdateApplicationData;
use App\Models\Application;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UpdateMyApplicationAction
{
    public function __construct(private readonly UpdateApplicationAction $updateApplication) {}

    /**
     * Let the applicant correct their application until it is complete; from then on only the staff change it.
     */
    public function execute(Application $application, UpdateApplicationData $data): Application
    {
        if (! ApplicationStatusEnum::from((int) $application->status)->isEditableByApplicant()) {
            throw new ConflictHttpException(__('Your application is complete, so only the staff can change its details now.'));
        }

        return $this->updateApplication->execute($application, $data);
    }
}
