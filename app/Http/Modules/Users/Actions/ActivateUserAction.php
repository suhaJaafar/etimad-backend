<?php

namespace App\Http\Modules\Users\Actions;

use App\Models\User;

class ActivateUserAction
{
    /**
     * Let a deactivated user sign in again.
     */
    public function execute(User $user): User
    {
        $user->update(['is_active' => true]);

        return $user;
    }
}
