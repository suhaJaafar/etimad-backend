<?php

namespace App\Http\Modules\Applications\Actions;

use App\Http\Modules\Applications\DTOs\UpdateApplicationData;
use App\Models\Application;
use Illuminate\Support\Facades\DB;

class UpdateApplicationAction
{
    public function __construct(private readonly RefreshApplicationStatusAction $refreshStatus) {}

    /**
     * Change the application's details. A new type changes the documents it is asked for, so its status follows.
     */
    public function execute(Application $application, UpdateApplicationData $data): Application
    {
        try {
            DB::beginTransaction();

            $application->update($data->toArray());

            if ($application->wasChanged('type')) {
                $this->refreshStatus->execute($application);
            }

            DB::commit();

            return $application;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
