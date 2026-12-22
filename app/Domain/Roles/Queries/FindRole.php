<?php

namespace App\Domain\Roles\Queries;

use App\Enums\Guard;
use App\Models\Role;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindRole
{
    /**
     * The guard's role with this id, or a 404 response.
     */
    public function handle(Guard $guard, string $id): Role
    {
        $role = Role::query()->forGuard($guard)->find($id);

        if (! $role) {
            throw new NotFoundHttpException(__('Role not found.'));
        }

        return $role;
    }
}
