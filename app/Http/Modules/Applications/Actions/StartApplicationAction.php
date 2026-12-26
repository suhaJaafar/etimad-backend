<?php

namespace App\Http\Modules\Applications\Actions;

use App\Http\Modules\Applications\DTOs\CreateApplicationData;
use App\Models\Application;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class StartApplicationAction
{
    public function __construct(private readonly CreateApplicationAction $createApplication) {}

    /**
     * Start the applicant's own application as a draft. An account follows one application.
     */
    public function execute(User $user, CreateApplicationData $data): Application
    {
        if ($user->application()->exists()) {
            throw new ConflictHttpException(__('You already have an application.'));
        }

        return $this->createApplication->execute($data);
    }
}
