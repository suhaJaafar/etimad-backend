<?php

namespace App\Domain\Applications\Actions;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SendForDecision
{
    /**
     * Pass an inspected application to the approver, once the officer has read the report. Every required document
     * must still be verified: one rejected or expired since the inspection has to be sorted out first.
     */
    public function handle(Application $application): Application
    {
        if ($application->status !== ApplicationStatus::Inspected) {
            throw new ConflictHttpException(__('Only an inspected application can be sent for the decision.'));
        }

        if (! $application->load('documents')->checklist()->isComplete()) {
            throw new ConflictHttpException(__('A required document is not verified any more. Sort it out before sending the application for the decision.'));
        }

        $application->update(['status' => ApplicationStatus::AwaitingDecision]);

        return $application;
    }
}
