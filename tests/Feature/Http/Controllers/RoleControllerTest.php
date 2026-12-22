<?php

use App\Models\Activity;
use App\Models\Admin;
use App\Models\Role;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('lists the admin roles with their permissions and counts, not the user roles', function () {
    $admin = adminWith(['roles.view']);
    $admin->roles->first()->givePermissionTo('users.view');
    Role::factory()->user()->create();

    $this->actingAs($admin, 'admin')->getJson('/api/admin/roles')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.users_count', 1)
        ->assertJsonPath('data.0.permissions', ['roles.view', 'users.view']);
});

it('creates a role, granting view with every other action', function () {
    $admin = adminWith(['roles.create']);

    $id = $this->actingAs($admin, 'admin')->postJson('/api/admin/roles', ['name' => 'Support', 'permissions' => ['users.edit']])
        ->assertCreated()
        ->assertJsonPath('message', 'Role created successfully.')
        ->assertJsonPath('data.is_locked', false)
        ->assertJsonPath('data.permissions', ['users.view', 'users.edit'])
        ->json('data.id');

    expect(Role::find($id)->guard_name)->toBe('admin')
        ->and(Activity::where('subject_type', 'role')->where('subject_id', $id)->pluck('description')->all())->toContain('role.created', 'role.updated');
});

it('rejects a duplicate name or an unknown permission', function (array $payload, string $field) {
    Role::factory()->create(['name' => 'Support']);
    $admin = adminWith(['roles.create']);

    $this->actingAs($admin, 'admin')->postJson('/api/admin/roles', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'duplicate name' => [['name' => 'Support'], 'name'],
    'unknown permission' => [['name' => 'Finance', 'permissions' => ['bookings.view']], 'permissions.0'],
    'user guard permission name' => [['name' => 'Finance', 'permissions' => ['roles.view', 'roles.view']], 'permissions.0'],
]);

it('updates a role and removes a module when view is taken away', function () {
    $admin = adminWith(['roles.edit']);
    $role = Role::factory()->create()->givePermissionTo(['users.view', 'users.edit']);

    $this->actingAs($admin, 'admin')->putJson("/api/admin/roles/{$role->id}", ['name' => 'Renamed', 'permissions' => ['users.edit', 'admins.create']])
        ->assertOk()
        ->assertJsonPath('data.name', 'Renamed')
        ->assertJsonPath('data.permissions', ['admins.view', 'admins.create']);
});

it('refuses to change or delete the locked role', function () {
    $admin = adminWith(['roles.edit', 'roles.delete']);
    $locked = Role::factory()->locked()->create();

    $this->actingAs($admin, 'admin')->putJson("/api/admin/roles/{$locked->id}", ['name' => 'Hacked'])
        ->assertForbidden()
        ->assertJsonPath('message', "The locked role can't be changed or deleted.");

    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/roles/{$locked->id}")->assertForbidden();

    expect($locked->fresh()->name)->not->toBe('Hacked');
});

it('deletes an empty role but keeps one that still has admins', function () {
    $admin = adminWith(['roles.delete']);
    $empty = Role::factory()->create();
    $held = Role::factory()->create();
    Admin::factory()->create()->assignRole($held);

    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/roles/{$empty->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Role deleted successfully.');

    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/roles/{$held->id}")
        ->assertConflict()
        ->assertJsonPath('message', 'This role still has accounts. Move them to another role first.');

    expect(Role::find($empty->id))->toBeNull()
        ->and(Role::find($held->id))->not->toBeNull();
});

it('returns 404 for a user role or an unknown id', function () {
    $admin = adminWith(['roles.view']);
    $userRole = Role::factory()->user()->create();

    $this->actingAs($admin, 'admin')->getJson("/api/admin/roles/{$userRole->id}")
        ->assertNotFound()
        ->assertJsonPath('message', 'Role not found.');

    $this->actingAs($admin, 'admin')->getJson('/api/admin/roles/999')->assertNotFound();
    $this->actingAs($admin, 'admin')->getJson('/api/admin/roles/abc')->assertNotFound();
});

it('requires the matching permission for each action', function (string $method, string $uri) {
    $admin = adminWith();
    Role::factory()->create();

    $this->actingAs($admin, 'admin')->json($method, $uri)->assertForbidden();
})->with([
    'index' => ['GET', '/api/admin/roles'],
    'store' => ['POST', '/api/admin/roles'],
    'show' => ['GET', '/api/admin/roles/1'],
    'update' => ['PUT', '/api/admin/roles/1'],
    'destroy' => ['DELETE', '/api/admin/roles/1'],
]);

it('requires a signed-in admin', function () {
    $this->getJson('/api/admin/roles')
        ->assertUnauthorized()
        ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.', 'errors' => null]);
});
