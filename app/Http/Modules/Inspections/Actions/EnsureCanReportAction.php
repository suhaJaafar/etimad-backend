<?php

namespace App\Http\Modules\Inspections\Actions;

use App\Models\Admin;
use App\Models\Inspection;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class EnsureCanReportAction
{
    /**
     * The report, photos included, is the assigned inspector's to make (or the Super Admin's), and only until it is filed.
     */
    public function execute(Inspection $inspection, Admin $inspector): void
    {
        if ($inspection->inspector_admin_id !== $inspector->id && ! $inspector->isOwner()) {
            throw new AccessDeniedHttpException(__('Only the inspector assigned to this visit can do this.'));
        }

        if ($inspection->isReported()) {
            throw new ConflictHttpException(__('The inspection report was filed, so it can\'t change.'));
        }
    }
}
