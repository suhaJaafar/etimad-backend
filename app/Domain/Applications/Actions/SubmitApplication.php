<?php

namespace App\Domain\Applications\Actions;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SubmitApplication
{
    public function __construct(private RefreshApplicationStatus $refreshStatus) {}

    /**
     * Send the draft to the staff. It may go with documents still missing: it then shows as incomplete until they come.
     */
    public function handle(Application $application): Application
    {
        if ($application->status !== ApplicationStatus::Draft) {
            throw new ConflictHttpException(__('This application was already submitted.'));
        }

        return DB::transaction(function () use ($application): Application {
            $application->fill(['status' => ApplicationStatus::UnderReview, 'submitted_at' => now()]);

            return $this->refreshStatus->handle($application);
        });
    }
}
