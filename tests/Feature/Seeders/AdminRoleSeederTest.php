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

    expect(Role::count())->toBe(count(AdminRoleSeeder::ROLES))
        ->and($owner->fresh()->hasPermissionTo('users.delete'))->toBeFalse();
});

it('seeds a Registration Officer who takes in and reviews applications but manages nothing else', function () {
    $this->seed([PermissionSeeder::class, AdminRoleSeeder::class]);

    $officer = Role::query()->forGuard(Guard::Admin)->firstWhere('name', 'Registration Officer');

    expect($officer->is_locked)->toBeFalse()
        ->and($officer->permissions->pluck('name')->sort()->values()->all())->toBe([
            'applications.create',
            'applications.edit',
            'applications.review',
            'applications.view',
            'document_types.view',
            'users.view',
        ]);
});
