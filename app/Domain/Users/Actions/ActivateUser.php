<?php

namespace App\Domain\Users\Actions;

use App\Models\User;

class ActivateUser
{
    /**
     * Let a deactivated user sign in again.
     */
    public function handle(User $user): User
    {
        $user->update(['is_active' => true]);

        return $user;
    }
}
