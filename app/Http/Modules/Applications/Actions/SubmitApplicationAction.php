<?php

namespace App\Http\Modules\Applications\Actions;

use App\ApplicationStatusEnum;
use App\Models\Application;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SubmitApplicationAction
{
    public function __construct(private readonly RefreshApplicationStatusAction $refreshStatus) {}

    /**
     * Send the draft to the staff. It may go with documents still missing: it then shows as incomplete until they come.
     */
    public function execute(Application $application): Application
    {
        if ((int) $application->status !== ApplicationStatusEnum::Draft->value) {
            throw new ConflictHttpException(__('This application was already submitted.'));
        }

        try {
            DB::beginTransaction();

            $application->fill(['status' => ApplicationStatusEnum::UnderReview->value, 'submitted_at' => now()]);
            $this->refreshStatus->execute($application);

            DB::commit();

            return $application;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
