<?php

namespace App\Http\Modules\Admins\Actions;

use App\Models\Admin;

class ActivateAdminAction
{
    /**
     * Let a deactivated admin sign in again.
     */
    public function execute(Admin $admin): Admin
    {
        $admin->update(['is_active' => true]);

        return $admin;
    }
}
