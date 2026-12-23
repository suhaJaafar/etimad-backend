<?php

namespace App\Domain\Inspections\Actions;

use App\Models\Admin;
use App\Models\Inspection;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class EnsureCanReport
{
    /**
     * The report, photos included, is the assigned inspector's to make (or the Super Admin's), and only until it is filed.
     */
    public function handle(Inspection $inspection, Admin $inspector): void
    {
        if ($inspection->inspector_admin_id !== $inspector->id && ! $inspector->isOwner()) {
            throw new AccessDeniedHttpException(__('Only the inspector assigned to this visit can do this.'));
        }

        if ($inspection->isReported()) {
            throw new ConflictHttpException(__('The inspection report was filed, so it can\'t change.'));
        }
    }
}
