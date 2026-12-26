<?php

use App\GuardEnum;
use App\Models\Role;
use Database\Seeders\AdminRoleSeeder;
use Database\Seeders\PermissionSeeder;

it('seeds a locked Super Admin role with every admin permission, only once', function () {
    $this->seed([PermissionSeeder::class, AdminRoleSeeder::class]);

    $owner = Role::query()->forGuard(GuardEnum::Admin)->firstWhere('name', 'Super Admin');

    expect($owner->is_locked)->toBeTruthy()
        ->and($owner->permissions->pluck('name')->sort()->values()->all())->toBe(collect(PermissionSeeder::namesFor(GuardEnum::Admin, '*'))->sort()->values()->all());

    $owner->revokePermissionTo('users.delete');
    $this->seed(AdminRoleSeeder::class);

    expect(Role::count())->toBe(count(AdminRoleSeeder::ROLES))
        ->and($owner->fresh()->hasPermissionTo('users.delete'))->toBeFalse();
});

it('seeds the working roles with only what their job needs', function (string $name, array $permissions) {
    $this->seed([PermissionSeeder::class, AdminRoleSeeder::class]);

    $role = Role::query()->forGuard(GuardEnum::Admin)->firstWhere('name', $name);

    expect($role->is_locked)->toBeFalsy()
        ->and($role->permissions->pluck('name')->sort()->values()->all())->toBe($permissions);
})->with([
    'the officer takes in, reviews and schedules' => ['Registration Officer', [
        'applications.create',
        'applications.edit',
        'applications.review',
        'applications.view',
        'dashboard.view',
        'document_types.view',
        'inspections.schedule',
        'inspections.view',
        'users.view',
    ]],
    'the inspector reports on visits' => ['Field Inspector', [
        'applications.view',
        'inspections.report',
        'inspections.view',
    ]],
    'the approver decides' => ['Approver', [
        'applications.decide',
        'applications.view',
        'dashboard.view',
        'document_types.view',
        'inspections.view',
    ]],
]);
