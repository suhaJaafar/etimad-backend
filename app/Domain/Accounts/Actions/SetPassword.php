<?php

namespace App\Domain\Accounts\Actions;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SetPassword
{
    /**
     * Replace an account's password on its behalf and sign it out of every device.
     */
    public function handle(Admin|User $account, string $password): void
    {
        DB::transaction(function () use ($account, $password): void {
            $account->update(['password' => $password]);
            $account->tokens()->delete();

            activity()->performedOn($account)->event('password_set')->log("{$account->getMorphClass()}.password_set");
        });
    }
}
