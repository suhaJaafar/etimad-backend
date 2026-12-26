<?php

namespace App\Http\Modules\Users\Actions;

use App\Http\Modules\Users\DTOs\UpdateUserData;
use App\Models\User;

class UpdateUserAction
{
    /**
     * Change the applicant's name, email or phone.
     */
    public function execute(User $user, UpdateUserData $data): User
    {
        $user->update($data->toArray());

        return $user;
    }
}
