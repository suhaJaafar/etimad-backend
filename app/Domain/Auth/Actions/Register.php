<?php

namespace App\Domain\Auth\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\NewAccessToken;

class Register
{
    /**
     * Create an applicant account and sign it in on the device straight away.
     *
     * @param  array{name: string, email: string, phone: string, password: string, device_name: string}  $data
     * @return array{NewAccessToken, User}
     */
    public function handle(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
            ]);

            $token = $user->createToken($data['device_name']);

            activity()->causedBy($user)->performedOn($user)->event('registered')->log("{$user->getMorphClass()}.registered");

            return [$token, $user];
        });
    }
}
