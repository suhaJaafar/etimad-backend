<?php

namespace App\Domain\Admins\Actions;

use App\Models\Admin;

class ActivateAdmin
{
    /**
     * Let a deactivated admin sign in again.
     */
    public function handle(Admin $admin): Admin
    {
        $admin->update(['is_active' => true]);

        return $admin;
    }
}
