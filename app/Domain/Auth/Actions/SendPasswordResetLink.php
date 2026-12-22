<?php

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Queries\FindAccountByEmail;
use App\Enums\Guard;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class SendPasswordResetLink
{
    public function __construct(private FindAccountByEmail $findAccount) {}

    /**
     * Email a reset link to a registered, active account of the guard. The broker throttles repeated requests.
     */
    public function handle(Guard $guard, string $email): void
    {
        $account = $this->findAccount->handle($guard, $email);

        $status = Password::broker($guard->passwordBroker())->sendResetLink(['email' => $account->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }
    }
}
