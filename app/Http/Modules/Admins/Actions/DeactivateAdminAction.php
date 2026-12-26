<?php

namespace App\Http\Modules\Admins\Actions;

use App\Models\Admin;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class DeactivateAdminAction
{
    /**
     * Deactivate an admin and end all their sessions. The Super Admin always stays active, and nobody locks themselves out.
     */
    public function execute(Admin $admin, Admin $actor): Admin
    {
        if ($admin->isOwner()) {
            throw new AccessDeniedHttpException(__('The Super Admin can\'t be deactivated or deleted.'));
        }

        if ($admin->is($actor)) {
            throw new AccessDeniedHttpException(__('You can\'t deactivate or delete your own account.'));
        }

        $admin->update(['is_active' => false, 'tokens_invalidated_at' => now()]);

        return $admin;
    }
}
