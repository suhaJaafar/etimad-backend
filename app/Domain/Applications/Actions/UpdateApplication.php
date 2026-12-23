<?php

namespace App\Domain\Applications\Actions;

use App\Models\Application;
use Illuminate\Support\Facades\DB;

class UpdateApplication
{
    public function __construct(private RefreshApplicationStatus $refreshStatus) {}

    /**
     * Change the application's details. A new type changes the documents it is asked for, so its status follows.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Application $application, array $data): Application
    {
        return DB::transaction(function () use ($application, $data): Application {
            $application->update($data);

            return $application->wasChanged('type') ? $this->refreshStatus->handle($application) : $application;
        });
    }
}
