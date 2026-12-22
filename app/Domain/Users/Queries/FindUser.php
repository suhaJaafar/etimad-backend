<?php

namespace App\Domain\Users\Queries;

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindUser
{
    /**
     * The user with this id, or a 404 response.
     */
    public function handle(string $id): User
    {
        $user = User::find($id);

        if (! $user) {
            throw new NotFoundHttpException(__('User not found.'));
        }

        return $user;
    }
}
