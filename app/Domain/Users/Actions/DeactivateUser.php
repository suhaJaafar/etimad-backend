<?php

namespace App\Domain\Users\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeactivateUser
{
    /**
     * Deactivate a user and end all their sessions.
     */
    public function handle(User $user): User
    {
        DB::transaction(function () use ($user): void {
            $user->update(['is_active' => false]);
            $user->tokens()->delete();
        });

        return $user;
    }
}
