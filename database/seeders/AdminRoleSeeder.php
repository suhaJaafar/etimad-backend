<?php

namespace Database\Seeders;

use App\Enums\Guard;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AdminRoleSeeder extends Seeder
{
    /**
     * The default admin roles, with their permissions as module => actions ('*' grants everything).
     *
     * @var array<string, array{locked: bool, permissions: array<string, list<string>>|string}>
     */
    public const ROLES = [
        'Super Admin' => ['locked' => true, 'permissions' => '*'],
        // Takes in the applications and reviews their documents; the staff can change it like any other role.
        'Registration Officer' => ['locked' => false, 'permissions' => [
            'applications' => ['view', 'create', 'edit', 'review'],
            'document_types' => ['view'],
            'users' => ['view'],
        ]],
    ];

    /**
     * Seed the default admin roles.
     */
    public function run(): void
    {
        foreach (self::ROLES as $name => $definition) {
            $role = Role::firstOrCreate(
                ['name' => $name, 'guard_name' => Guard::Admin->value],
                ['is_locked' => $definition['locked']],
            );

            // Grant permissions only once, so reseeding never overrides changes made by the admin team.
            if ($role->wasRecentlyCreated) {
                $role->givePermissionTo(PermissionSeeder::namesFor(Guard::Admin, $definition['permissions']));
            }
        }
    }
}
