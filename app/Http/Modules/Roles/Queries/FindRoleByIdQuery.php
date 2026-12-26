<?php

namespace App\Http\Modules\Roles\Queries;

use App\GuardEnum;
use App\Models\Role;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FindRoleByIdQuery
{
    /**
     * The guard's role with this id, or a 404 response.
     */
    public function execute(GuardEnum $guard, string $id): Role
    {
        $role = Role::query()->forGuard($guard)->find($id);

        if (! $role) {
            throw new NotFoundHttpException(__('Role not found.'));
        }

        return $role;
    }
}
