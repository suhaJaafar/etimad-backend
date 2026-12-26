<?php

namespace App\Http\Modules\Users\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteUserAction
{
    /**
     * Delete a user with their notifications. Their application stays, without an account, since it is the company's file.
     */
    public function execute(User $user): void
    {
        try {
            DB::beginTransaction();

            $user->notifications()->delete();
            $user->delete();

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
