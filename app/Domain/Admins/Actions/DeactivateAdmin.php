<?php

namespace App\Domain\Admins\Actions;

use App\Models\Admin;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class DeactivateAdmin
{
    /**
     * Deactivate an admin and end all their sessions. The Super Admin always stays active, and nobody locks themselves out.
     */
    public function handle(Admin $admin, Admin $actor): Admin
    {
        if ($admin->isOwner()) {
            throw new AccessDeniedHttpException(__('The Super Admin can\'t be deactivated or deleted.'));
        }

        if ($admin->is($actor)) {
            throw new AccessDeniedHttpException(__('You can\'t deactivate or delete your own account.'));
        }

        DB::transaction(function () use ($admin): void {
            $admin->update(['is_active' => false]);
            $admin->tokens()->delete();
        });

        return $admin;
    }
}
