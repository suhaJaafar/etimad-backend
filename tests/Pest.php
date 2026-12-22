<?php

use App\Models\Admin;
use App\Models\Role;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->in('Feature');

/**
 * An admin whose role grants the given admin permissions.
 *
 * @param  list<string>  $permissions
 */
function adminWith(array $permissions = [], bool $locked = false): Admin
{
    $role = Role::factory()->create(['is_locked' => $locked])->givePermissionTo($permissions);

    return Admin::factory()->create()->assignRole($role);
}
