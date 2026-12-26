<?php

namespace App\Http\Modules\Auth\Actions;

use App\Http\Modules\Auth\DTOs\UpdateProfileData;
use App\Models\User;

class UpdateProfileAction
{
    /**
     * Change the signed-in applicant's name or phone. The email and password have their own flows.
     */
    public function execute(User $user, UpdateProfileData $data): User
    {
        $user->update($data->toArray());

        return $user;
    }
}
