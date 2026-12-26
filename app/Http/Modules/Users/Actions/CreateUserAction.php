<?php

namespace App\Http\Modules\Users\Actions;

use App\Http\Modules\Users\DTOs\CreateUserData;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CreateUserAction
{
    /**
     * Create an active applicant account on behalf of the staff, for someone who can't sign up by themselves.
     */
    public function execute(CreateUserData $data): User
    {
        return User::create([
            'name' => $data->name,
            'email' => $data->email,
            'phone' => $data->phone,
            'password' => Hash::make($data->password),
            'is_active' => true,
        ]);
    }
}
