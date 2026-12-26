<?php

namespace App\Http\Modules\Admins\Actions;

use App\Http\Modules\Admins\DTOs\CreateAdminData;
use App\Models\Admin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CreateAdminAction
{
    /**
     * Add an active admin to the team with one of its roles.
     */
    public function execute(CreateAdminData $data): Admin
    {
        try {
            DB::beginTransaction();

            $admin = Admin::create([
                'name' => $data->name,
                'email' => $data->email,
                'password' => Hash::make($data->password),
                'is_active' => true,
            ]);
            $admin->syncRoles($data->roleId);

            DB::commit();

            return $admin;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
