<?php

namespace App\Http\Modules\Applications\Actions;

use App\ApplicationStatusEnum;
use App\Models\Application;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DeleteMyApplicationAction
{
    public function __construct(private DeleteApplicationAction $deleteApplication) {}

    /**
     * Let the applicant discard a draft. Once submitted, the application is the staff's to withdraw.
     */
    public function execute(Application $application): void
    {
        if ((int) $application->status !== ApplicationStatusEnum::Draft->value) {
            throw new ConflictHttpException(__('A submitted application can\'t be deleted. Contact the staff to withdraw it.'));
        }

        $this->deleteApplication->execute($application);
    }
}
