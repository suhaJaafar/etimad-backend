<?php

namespace App\Domain\Roles\Actions;

use App\Models\Role;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DeleteRole
{
    /**
     * Delete a role. The locked role and roles that still have accounts stay.
     */
    public function handle(Role $role): void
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
