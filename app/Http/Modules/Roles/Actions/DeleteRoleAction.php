<?php

namespace App\Http\Modules\Roles\Actions;

use App\Models\Role;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DeleteRoleAction
{
    /**
     * Delete a role. The locked role and roles that still have accounts stay.
     */
    public function execute(Role $role): void
    {
        if ($role->is_locked) {
            throw new AccessDeniedHttpException(__('The locked role can\'t be changed or deleted.'));
        }

        if ($role->users()->exists()) {
            throw new ConflictHttpException(__('This role still has accounts. Move them to another role first.'));
        }

        $role->delete();
    }
}
