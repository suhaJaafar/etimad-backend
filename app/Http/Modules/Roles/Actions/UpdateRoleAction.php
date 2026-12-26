<?php

namespace App\Http\Modules\Roles\Actions;

use App\Http\Modules\Roles\DTOs\UpdateRoleData;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class UpdateRoleAction
{
    /**
     * Rename a role or replace its permissions. The locked role can't be changed.
     */
    public function execute(Role $role, UpdateRoleData $data): Role
    {
        if ($role->is_locked) {
            throw new AccessDeniedHttpException(__('The locked role can\'t be changed or deleted.'));
        }

        try {
            DB::beginTransaction();

            if ($data->name !== null) {
                $role->update(['name' => $data->name]);
            }

            if ($data->permissions !== null) {
                $role->syncPermissions($role->applyViewRule($data->permissions));
            }

            DB::commit();

            return $role;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
