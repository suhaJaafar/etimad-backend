<?php

namespace App\Domain\Users\Actions;

use App\Models\User;

class CreateUser
{
    /**
     * Create an active applicant account on behalf of the staff, for someone who can't sign up by themselves.
     *
     * @param  array{name: string, email: string, phone: string, password: string}  $data
     */
    public function handle(array $data): User
    {
        return User::create([...$data, 'is_active' => true]);
    }
}
