<?php

namespace Database\Seeders;

use App\GuardEnum;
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
        // Takes in the applications, reviews their documents, schedules the inspections and sends them for the decision.
        // The staff can change these roles like any other.
        'Registration Officer' => ['locked' => false, 'permissions' => [
            'applications' => ['view', 'create', 'edit', 'review'],
            'dashboard' => ['view'],
            'document_types' => ['view'],
            'inspections' => ['view', 'schedule'],
            'users' => ['view'],
        ]],
        // Visits the sites, uploads the photos and files the reports.
        'Field Inspector' => ['locked' => false, 'permissions' => [
            'applications' => ['view'],
            'inspections' => ['view', 'report'],
        ]],
        // Approves or rejects the applications the officers send.
        'Approver' => ['locked' => false, 'permissions' => [
            'applications' => ['view', 'decide'],
            'dashboard' => ['view'],
            'document_types' => ['view'],
            'inspections' => ['view'],
        ]],
    ];

    /**
     * Seed the default admin roles.
     */
    public function run(): void
    {
        foreach (self::ROLES as $name => $definition) {
            $role = Role::firstOrCreate(
                ['name' => $name, 'guard_name' => GuardEnum::Admin->value],
                ['is_locked' => $definition['locked']],
            );

            // Grant permissions only once, so reseeding never overrides changes made by the admin team.
            if ($role->wasRecentlyCreated) {
                $role->givePermissionTo(PermissionSeeder::namesFor(GuardEnum::Admin, $definition['permissions']));
            }
        }
    }
}
