<?php

namespace App\Domain\Roles\Actions;

use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class UpdateRole
{
    /**
     * Rename a role or replace its permissions. The locked role can't be changed.
     *
     * @param  array{name?: string, permissions?: list<string>}  $data
     */
    public function handle(Role $role, array $data): Role
    {
        if ($role->is_locked) {
            throw new AccessDeniedHttpException(__('The locked role can\'t be changed or deleted.'));
        }

        return DB::transaction(function () use ($role, $data): Role {
            if (isset($data['name'])) {
                $role->update(['name' => $data['name']]);
            }

            if (isset($data['permissions'])) {
                $role->syncPermissions($role->applyViewRule($data['permissions']));
            }

            return $role;
        });
    }
}
