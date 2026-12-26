<?php

namespace App\Http\Modules\Auth\Actions;

use App\Http\Modules\Auth\DTOs\ForgotPasswordData;
use App\Http\Modules\Auth\Queries\FindAccountByEmailQuery;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class SendPasswordResetLinkAction
{
    public function __construct(private readonly FindAccountByEmailQuery $findAccount) {}

    /**
     * Email a reset link to a registered, active account of the guard. The broker throttles repeated requests.
     */
    public function execute(ForgotPasswordData $data): void
    {
        $account = $this->findAccount->execute($data->guard, $data->email);

        $status = Password::broker($data->guard->passwordBroker())->sendResetLink(['email' => $account->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }
    }
}
