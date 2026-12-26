<?php

namespace App\Http\Modules\Auth\Actions;

use App\Http\Modules\Auth\DTOs\ResetPasswordData;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class ResetPasswordAction
{
    /**
     * Set a new password from an emailed reset token and sign the account out of every device.
     */
    public function execute(ResetPasswordData $data): void
    {
        $status = Password::broker($data->guard->passwordBroker())->reset($data->credentials(), function (Admin|User $account, string $password): void {
            $account->update(['password' => Hash::make($password), 'tokens_invalidated_at' => now()]);

            activity()->causedBy($account)->performedOn($account)->event('password_reset')->log("{$account->getMorphClass()}.password_reset");

            event(new PasswordReset($account));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }
    }
}
