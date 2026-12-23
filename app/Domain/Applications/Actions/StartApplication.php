<?php

namespace App\Domain\Applications\Actions;

use App\Enums\ApplicationSource;
use App\Models\Application;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class StartApplication
{
    public function __construct(private CreateApplication $createApplication) {}

    /**
     * Start the applicant's own application as a draft. An account follows one application.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, array $data): Application
    {
        if ($user->application()->exists()) {
            throw new ConflictHttpException(__('You already have an application.'));
        }

        return $this->createApplication->handle([...$data, 'user_id' => $user->id], ApplicationSource::Portal);
    }
}
