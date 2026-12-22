<?php

namespace App\Domain\Admins\Actions;

use App\Models\Admin;
use Illuminate\Support\Facades\DB;

class CreateAdmin
{
    /**
     * Add an active admin to the team with one of its roles.
     *
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function handle(array $data, int $roleId): Admin
    {
        return DB::transaction(function () use ($data, $roleId): Admin {
            $admin = Admin::create([...$data, 'is_active' => true]);

            return $admin->syncRoles($roleId);
        });
    }
}
