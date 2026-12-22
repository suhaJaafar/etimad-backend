<?php

namespace App\Domain\Users\Actions;

use App\Models\User;

class UpdateUser
{
    /**
     * Change the applicant's name, email or phone.
     *
     * @param  array{name?: string, email?: string, phone?: string}  $data
     */
    public function handle(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }
}
