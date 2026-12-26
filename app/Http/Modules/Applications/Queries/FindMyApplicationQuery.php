<?php

namespace App\Http\Modules\Applications\Queries;

use App\Models\Application;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindMyApplicationQuery
{
    /**
     * The applicant's application, or a 404 response until they start one.
     */
    public function execute(User $user): Application
    {
        $application = $user->application()->first();

        if (! $application) {
            throw new NotFoundHttpException(__('You have not started an application yet.'));
        }

        return $application;
    }
}
