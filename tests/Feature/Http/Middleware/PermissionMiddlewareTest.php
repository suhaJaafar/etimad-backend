<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('forbids an admin without the permission with the shared error shape', function () {
    $this->actingAs(adminWith(['users.view']), 'admin')->getJson('/api/admin/roles')
        ->assertForbidden()
        ->assertExactJson(['success' => false, 'message' => 'User does not have the right permissions.', 'errors' => null]);
});

it('lets a locked role through every permission check', function () {
    $this->actingAs(adminWith([], locked: true), 'admin')->getJson('/api/admin/roles')->assertOk();
});

it('keeps the guards apart: a user role named like an admin permission grants nothing on admin routes', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::factory()->user()->create());

    $this->actingAs($user, 'user')->getJson('/api/admin/roles')->assertUnauthorized();
});
