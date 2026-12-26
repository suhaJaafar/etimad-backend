<?php

namespace Database\Seeders;

use App\GuardEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * The actions available on each module, per guard. Each permission is named "module.action".
     *
     * @var array<string, array<string, list<string>>>
     */
    public const MODULES = [
        'admin' => [
            'admins' => ['view', 'create', 'edit', 'delete'],
            'applications' => ['view', 'create', 'edit', 'review', 'decide', 'delete'],
            'dashboard' => ['view'],
            'document_types' => ['view', 'create', 'edit', 'delete'],
            'inspections' => ['view', 'schedule', 'report'],
            'roles' => ['view', 'create', 'edit', 'delete'],
            'users' => ['view', 'create', 'edit', 'delete'],
        ],
        'user' => [],
    ];

    /**
     * Seed the permission catalog.
     */
    public function run(): void
    {
        foreach (GuardEnum::cases() as $guard) {
            foreach (self::namesFor($guard, '*') as $name) {
                Permission::firstOrCreate(['name' => $name, 'guard_name' => $guard->value]);
            }
        }

        // The seeders run without model events, so the package can't clear its cache by itself.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Get the names of the permissions granted as module => actions, or of every permission of the guard for '*'.
     *
     * @param  array<string, list<string>>|string  $grants
     * @return list<string>
     */
    public static function namesFor(GuardEnum $guard, array|string $grants): array
    {
        $names = [];

        foreach ($grants === '*' ? self::MODULES[$guard->value] : $grants as $module => $actions) {
            foreach ($actions as $action) {
                $names[] = "{$module}.{$action}";
            }
        }

        return $names;
    }
}
