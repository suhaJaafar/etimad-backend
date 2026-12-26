<?php

namespace App\Http\Modules\Accounts\Actions;

use App\Http\Modules\Accounts\DTOs\SetPasswordData;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SetPasswordAction
{
    /**
     * Replace an account's password on its behalf and sign it out of every device.
     */
    public function execute(Admin|User $account, SetPasswordData $data): void
    {
        try {
            DB::beginTransaction();

            $account->update(['password' => Hash::make($data->password), 'tokens_invalidated_at' => now()]);

            activity()->performedOn($account)->event('password_set')->log("{$account->getMorphClass()}.password_set");

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
