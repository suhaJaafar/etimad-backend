<?php

namespace App\Http\Modules\Users\Actions;

use App\Models\User;

class DeactivateUserAction
{
    /**
     * Deactivate a user and end all their sessions.
     */
    public function execute(User $user): User
    {
        $user->update(['is_active' => false, 'tokens_invalidated_at' => now()]);

        return $user;
    }
}
