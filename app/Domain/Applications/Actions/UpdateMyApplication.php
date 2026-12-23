<?php

namespace App\Domain\Applications\Actions;

use App\Models\Application;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UpdateMyApplication
{
    public function __construct(private UpdateApplication $updateApplication) {}

    /**
     * Let the applicant correct their application until it is complete; from then on only the staff change it.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Application $application, array $data): Application
    {
        if (! $application->status->isEditableByApplicant()) {
            throw new ConflictHttpException(__('Your application is complete, so only the staff can change its details now.'));
        }

        return $this->updateApplication->handle($application, $data);
    }
}
