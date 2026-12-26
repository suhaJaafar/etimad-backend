<?php

namespace App\Http\Modules\Roles\Actions;

use App\GuardEnum;
use App\Http\Modules\Roles\DTOs\CreateRoleData;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class CreateRoleAction
{
    /**
     * Create a role of the guard with its permissions, applying the view rule.
     */
    public function execute(GuardEnum $guard, CreateRoleData $data): Role
    {
        try {
            DB::beginTransaction();

            $role = Role::create([
                'name' => $data->name,
                'guard_name' => $guard->value,
                'is_locked' => false,
            ]);
            $role->syncPermissions($role->applyViewRule($data->permissions));

            DB::commit();

            return $role;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
