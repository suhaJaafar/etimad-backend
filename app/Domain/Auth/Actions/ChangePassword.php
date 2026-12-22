<?php

namespace App\Domain\Auth\Actions;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ChangePassword
{
    /**
     * Replace the password of a signed-in account and sign out its other devices; the current session stays.
     */
    public function handle(Admin|User $account, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $account->password)) {
            throw ValidationException::withMessages(['current_password' => __('The current password is incorrect.')]);
        }

        DB::transaction(function () use ($account, $newPassword): void {
            $account->update(['password' => $newPassword]);

            $account->tokens()->whereKeyNot($account->currentAccessToken()->getKey())->delete();

            activity()->causedBy($account)->performedOn($account)->event('password_changed')->log("{$account->getMorphClass()}.password_changed");
        });
    }
}
