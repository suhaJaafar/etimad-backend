<?php

namespace App\Http\Modules\Auth\Actions;

use App\Http\Modules\Auth\DTOs\LoginData;
use App\Http\Modules\Auth\Queries\FindAccountByEmailQuery;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginAction
{
    public function __construct(private readonly FindAccountByEmailQuery $findAccount) {}

    /**
     * Exchange the email and password for a JWT of the guard.
     *
     * @return array{string, Admin|User}
     */
    public function execute(LoginData $data): array
    {
        $account = $this->findAccount->execute($data->guard, $data->email);

        if (! Hash::check($data->password, $account->password)) {
            throw ValidationException::withMessages(['password' => __('The password is incorrect.')]);
        }

        $token = auth($data->guard->value)->login($account);

        activity()->causedBy($account)->performedOn($account)->event('logged_in')->log("{$account->getMorphClass()}.logged_in");

        return [$token, $account];
    }
}
