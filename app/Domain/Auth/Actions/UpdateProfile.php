<?php

namespace App\Domain\Auth\Actions;

use App\Models\User;

class UpdateProfile
{
    /**
     * Change the signed-in applicant's name or phone. The email and password have their own flows.
     *
     * @param  array{name?: string, phone?: string}  $data
     */
    public function handle(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }
}
