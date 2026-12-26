<?php

namespace App\Http\Modules\Admins\Actions;

use App\Models\Admin;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class DeleteAdminAction
{
    /**
     * Delete an admin; their tokens no longer resolve to an account. The Super Admin can't be deleted, and nobody deletes themselves.
     */
    public function execute(Admin $admin, Admin $actor): void
    {
        if ($admin->isOwner()) {
            throw new AccessDeniedHttpException(__('The Super Admin can\'t be deactivated or deleted.'));
        }

        if ($admin->is($actor)) {
            throw new AccessDeniedHttpException(__('You can\'t deactivate or delete your own account.'));
        }

        $admin->delete();
    }
}
