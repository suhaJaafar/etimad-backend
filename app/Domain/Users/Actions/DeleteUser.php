<?php

namespace App\Domain\Users\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteUser
{
    /**
     * Delete a user with their sessions and notifications. Their application stays, without an account, since it is
     * the company's file.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->notifications()->delete();
            $user->delete();
        });
    }
}
