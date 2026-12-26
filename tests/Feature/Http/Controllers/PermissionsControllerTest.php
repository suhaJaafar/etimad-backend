<?php

use App\GuardEnum;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('lists the whole admin permission catalog to an admin who can view roles', function () {
    $admin = adminWith(['roles.view']);

    $this->actingAs($admin, 'admin')->getJson('/api/admin/permissions')
        ->assertOk()
        ->assertJsonPath('data', PermissionSeeder::namesFor(GuardEnum::Admin, '*'));

    $this->actingAs(adminWith(), 'admin')->getJson('/api/admin/permissions')->assertForbidden();
});

it('lists only the permissions the signed-in admin passes', function () {
    $admin = adminWith(['users.view', 'users.edit']);

    $this->actingAs($admin, 'admin')->getJson('/api/admin/me/permissions')
        ->assertOk()
        ->assertJsonPath('data', ['users.view', 'users.edit']);
});

it('lists every permission to the holder of a locked role', function () {
    $owner = adminWith([], locked: true);

    $this->actingAs($owner, 'admin')->getJson('/api/admin/me/permissions')
        ->assertOk()
        ->assertJsonPath('data', PermissionSeeder::namesFor(GuardEnum::Admin, '*'));
});
