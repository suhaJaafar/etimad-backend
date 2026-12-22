<?php

namespace App\Domain\Auth\Actions;

use App\Domain\Auth\Queries\FindAccountByEmail;
use App\Enums\Guard;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;

class Login
{
    public function __construct(private FindAccountByEmail $findAccount) {}

    /**
     * Exchange the email and password for an access token named after the device, the way Sanctum documents mobile tokens.
     *
     * @return array{NewAccessToken, Admin|User}
     */
    public function handle(Guard $guard, string $email, string $password, string $deviceName): array
    {
        $account = $this->findAccount->handle($guard, $email);

        if (! Hash::check($password, $account->password)) {
            throw ValidationException::withMessages(['password' => __('The password is incorrect.')]);
        }

        $token = $account->createToken($deviceName);

        activity()->causedBy($account)->performedOn($account)->event('logged_in')->log("{$account->getMorphClass()}.logged_in");

        return [$token, $account];
    }
}
