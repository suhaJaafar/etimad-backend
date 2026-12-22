<?php

use App\Enums\Guard;
use App\Models\Role;
use Database\Seeders\AdminRoleSeeder;
use Database\Seeders\PermissionSeeder;

it('seeds a locked Super Admin role with every admin permission, only once', function () {
    $this->seed([PermissionSeeder::class, AdminRoleSeeder::class]);

    $owner = Role::query()->forGuard(Guard::Admin)->firstWhere('name', 'Super Admin');

    expect($owner->is_locked)->toBeTrue()
        ->and($owner->permissions->pluck('name')->sort()->values()->all())->toBe(collect(PermissionSeeder::namesFor(Guard::Admin, '*'))->sort()->values()->all());

    $owner->revokePermissionTo('users.delete');
    $this->seed(AdminRoleSeeder::class);

    expect(Role::count())->toBe(1)
        ->and($owner->fresh()->hasPermissionTo('users.delete'))->toBeFalse();
});
