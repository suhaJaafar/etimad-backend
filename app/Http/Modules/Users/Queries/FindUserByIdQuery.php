<?php

namespace App\Http\Modules\Users\Queries;

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindUserByIdQuery
{
    /**
     * The user with this id, or a 404 response.
     */
    public function execute(string $id): User
    {
        $user = User::find($id);

        if (! $user) {
            throw new NotFoundHttpException(__('User not found.'));
        }

        return $user;
    }
}
