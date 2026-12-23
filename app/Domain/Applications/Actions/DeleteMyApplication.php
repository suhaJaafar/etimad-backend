<?php

namespace App\Domain\Applications\Actions;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DeleteMyApplication
{
    public function __construct(private DeleteApplication $deleteApplication) {}

    /**
     * Let the applicant discard a draft. Once submitted, the application is the staff's to withdraw.
     */
    public function handle(Application $application): void
    {
        if ($application->status !== ApplicationStatus::Draft) {
            throw new ConflictHttpException(__('A submitted application can\'t be deleted. Contact the staff to withdraw it.'));
        }

        $this->deleteApplication->handle($application);
    }
}
