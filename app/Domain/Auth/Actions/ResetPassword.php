<?php

namespace App\Domain\Auth\Actions;

use App\Enums\Guard;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class ResetPassword
{
    /**
     * Set a new password from an emailed reset token and sign the account out of every device.
     *
     * @param  array{email: string, token: string, password: string}  $credentials
     */
    public function handle(Guard $guard, array $credentials): void
    {
        $status = Password::broker($guard->passwordBroker())->reset($credentials, function (Admin|User $account, string $password): void {
            $account->update(['password' => $password]);
            $account->tokens()->delete();

            activity()->causedBy($account)->performedOn($account)->event('password_reset')->log("{$account->getMorphClass()}.password_reset");

            event(new PasswordReset($account));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }
    }
}
