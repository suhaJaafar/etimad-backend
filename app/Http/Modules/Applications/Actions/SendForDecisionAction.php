<?php

namespace App\Http\Modules\Applications\Actions;

use App\ApplicationStatusEnum;
use App\Models\Application;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SendForDecisionAction
{
    /**
     * Pass an inspected application to the approver, once the officer has read the report. Every required document
     * must still be verified: one rejected or expired since the inspection has to be sorted out first.
     */
    public function execute(Application $application): Application
    {
        if ((int) $application->status !== ApplicationStatusEnum::Inspected->value) {
            throw new ConflictHttpException(__('Only an inspected application can be sent for the decision.'));
        }

        if (! $application->load('documents')->checklist()->isComplete()) {
            throw new ConflictHttpException(__('A required document is not verified any more. Sort it out before sending the application for the decision.'));
        }

        $application->update(['status' => ApplicationStatusEnum::AwaitingDecision->value]);

        return $application;
    }
}
