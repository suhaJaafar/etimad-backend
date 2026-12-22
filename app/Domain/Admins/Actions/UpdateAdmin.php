<?php

namespace App\Domain\Admins\Actions;

use App\Models\Admin;
use Illuminate\Support\Facades\DB;

class UpdateAdmin
{
    /**
     * Change the admin's name, email or role.
     *
     * @param  array{name?: string, email?: string}  $data
     * @param  int|null  $roleId  null when the request did not send a role
     */
    public function handle(Admin $admin, array $data, ?int $roleId): Admin
    {
        DB::transaction(function () use ($admin, $data, $roleId): void {
            $admin->update($data);

            if ($roleId !== null) {
                $admin->syncRoles($roleId);
            }
        });

        return $admin;
    }
}
