<?php

namespace App\Http\Modules\Admins\Actions;

use App\Http\Modules\Admins\DTOs\UpdateAdminData;
use App\Models\Admin;
use Illuminate\Support\Facades\DB;

class UpdateAdminAction
{
    /**
     * Change the admin's name, email or role.
     */
    public function execute(Admin $admin, UpdateAdminData $data): Admin
    {
        try {
            DB::beginTransaction();

            $admin->update($data->toArray());

            if ($data->roleId !== null) {
                $admin->syncRoles($data->roleId);
            }

            DB::commit();

            return $admin;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
