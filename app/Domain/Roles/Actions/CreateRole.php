<?php

namespace App\Domain\Roles\Actions;

use App\Enums\Guard;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class CreateRole
{
    /**
     * Create a role of the guard with its permissions, applying the view rule.
     *
     * @param  array{name: string, permissions?: list<string>}  $data
     */
    public function handle(Guard $guard, array $data): Role
    {
        return DB::transaction(function () use ($guard, $data): Role {
            $role = Role::create([
                'name' => $data['name'],
                'guard_name' => $guard->value,
                'is_locked' => false,
            ]);

            $role->syncPermissions($role->applyViewRule($data['permissions'] ?? []));

            return $role;
        });
    }
}
