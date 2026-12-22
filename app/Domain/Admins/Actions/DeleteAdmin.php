<?php

namespace App\Domain\Admins\Actions;

use App\Models\Admin;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class DeleteAdmin
{
    /**
     * Delete an admin with their sessions. The Super Admin can't be deleted, and nobody deletes themselves.
     */
    public function handle(Admin $admin, Admin $actor): void
    {
        if ($admin->isOwner()) {
            throw new AccessDeniedHttpException(__('The Super Admin can\'t be deactivated or deleted.'));
        }

        if ($admin->is($actor)) {
            throw new AccessDeniedHttpException(__('You can\'t deactivate or delete your own account.'));
        }

        DB::transaction(function () use ($admin): void {
            $admin->tokens()->delete();
            $admin->delete();
        });
    }
}
