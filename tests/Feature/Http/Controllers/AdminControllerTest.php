<?php

use App\Models\Activity;
use App\Models\Admin;
use App\Models\Role;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('lists the admins with their role, filtered by role or searched by name and email', function () {
    $admin = adminWith(['admins.view']);
    $support = Role::factory()->create(['name' => 'Support']);
    $alice = Admin::factory()->create(['name' => 'Alice', 'email' => 'alice@example.com'])->assignRole($support);
    Admin::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com'])->assignRole($support);

    $this->actingAs($admin, 'admin')->getJson('/api/admin/admins')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.1.role', ['id' => $support->id, 'name' => 'Support']);

    $this->actingAs($admin, 'admin')->getJson("/api/admin/admins?role_id={$support->id}")->assertJsonCount(2, 'data');

    $this->actingAs($admin, 'admin')->getJson('/api/admin/admins?search=alice@')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $alice->id);
});

it('creates an active admin with a role who can sign in', function () {
    $admin = adminWith(['admins.create']);
    $role = Role::factory()->create();

    $id = $this->actingAs($admin, 'admin')->postJson('/api/admin/admins', [
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        'role_id' => $role->id,
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Admin created successfully.')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.role.id', $role->id)
        ->assertJsonMissingPath('data.password')
        ->json('data.id');

    expect(Hash::check('secret123', Admin::find($id)->password))->toBeTrue()
        ->and(Activity::where('subject_type', 'admin')->where('subject_id', $id)->where('causer_id', $admin->id)->pluck('description')->all())->toContain('admin.created');

    $this->postJson('/api/admin/auth/login', ['email' => 'alice@example.com', 'password' => 'secret123'])->assertOk();
});

it('rejects a duplicate email, a weak password or the locked role', function (callable $payload, string $field) {
    Admin::factory()->create(['email' => 'taken@example.com']);
    $admin = adminWith(['admins.create']);
    $valid = ['name' => 'Alice', 'email' => 'alice@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123'];

    $this->actingAs($admin, 'admin')->postJson('/api/admin/admins', [...$valid, ...$payload()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'duplicate email' => [fn () => ['email' => 'taken@example.com', 'role_id' => Role::factory()->create()->id], 'email'],
    'weak password' => [fn () => ['password' => 'short', 'password_confirmation' => 'short', 'role_id' => Role::factory()->create()->id], 'password'],
    'unconfirmed password' => [fn () => ['password_confirmation' => 'other1234', 'role_id' => Role::factory()->create()->id], 'password'],
    'locked role' => [fn () => ['role_id' => Role::factory()->locked()->create()->id], 'role_id'],
    'user guard role' => [fn () => ['role_id' => Role::factory()->user()->create()->id], 'role_id'],
]);

it('updates an admin and moves them to another role', function () {
    $admin = adminWith(['admins.edit']);
    $target = Admin::factory()->create()->assignRole(Role::factory()->create());
    $role = Role::factory()->create(['name' => 'Finance']);

    $this->actingAs($admin, 'admin')->putJson("/api/admin/admins/{$target->id}", ['name' => 'Renamed', 'role_id' => $role->id])
        ->assertOk()
        ->assertJsonPath('data.name', 'Renamed')
        ->assertJsonPath('data.role.name', 'Finance');

    expect($target->fresh()->roles->pluck('name')->all())->toBe(['Finance']);
});

it('keeps the Super Admin in their role', function () {
    $admin = adminWith(['admins.edit']);
    $owner = adminWith([], locked: true);

    $this->actingAs($admin, 'admin')->putJson("/api/admin/admins/{$owner->id}", ['role_id' => Role::factory()->create()->id])
        ->assertUnprocessable()
        ->assertJsonPath('errors.role_id.0', 'The Super Admin keeps the Super Admin role.');
});

it('deactivates an admin, ending their sessions, and activates them again', function () {
    $admin = adminWith(['admins.edit']);
    $target = Admin::factory()->create();
    $token = JWTAuth::fromUser($target);

    $this->actingAs($admin, 'admin')->postJson("/api/admin/admins/{$target->id}/deactivate")
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    forgetSession();
    $this->withToken($token)->getJson('/api/admin/auth/me')->assertUnauthorized();

    $this->withoutToken()->actingAs($admin, 'admin')->postJson("/api/admin/admins/{$target->id}/activate")
        ->assertOk()
        ->assertJsonPath('data.is_active', true);
});

it('refuses to deactivate or delete the Super Admin or yourself', function () {
    $admin = adminWith(['admins.edit', 'admins.delete']);
    $owner = adminWith([], locked: true);

    $this->actingAs($admin, 'admin')->postJson("/api/admin/admins/{$owner->id}/deactivate")
        ->assertForbidden()
        ->assertJsonPath('message', "The Super Admin can't be deactivated or deleted.");
    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/admins/{$owner->id}")->assertForbidden();

    $this->actingAs($admin, 'admin')->postJson("/api/admin/admins/{$admin->id}/deactivate")
        ->assertForbidden()
        ->assertJsonPath('message', "You can't deactivate or delete your own account.");
    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/admins/{$admin->id}")->assertForbidden();

    expect(Admin::count())->toBe(2)->and($owner->fresh()->is_active)->toBeTruthy();
});

it('sets a new password for an admin and signs them out everywhere', function () {
    $admin = adminWith(['admins.edit']);
    $target = Admin::factory()->create();
    $token = JWTAuth::fromUser($target);

    $this->actingAs($admin, 'admin')->putJson("/api/admin/admins/{$target->id}/password", ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])
        ->assertOk()
        ->assertJsonPath('message', 'Password set successfully.');

    expect(Hash::check('newpass123', $target->fresh()->password))->toBeTrue()
        ->and(Activity::where('subject_type', 'admin')->where('subject_id', $target->id)->pluck('description')->all())->toContain('admin.password_set');

    forgetSession();
    $this->withToken($token)->getJson('/api/admin/auth/me')->assertUnauthorized();
});

it('ends every session of an admin', function () {
    $admin = adminWith(['admins.edit']);
    $target = Admin::factory()->create();
    $token = JWTAuth::fromUser($target);

    $this->actingAs($admin, 'admin')->postJson("/api/admin/admins/{$target->id}/end-sessions")
        ->assertOk()
        ->assertJsonPath('message', 'The admin was signed out of every device.');

    expect($target->fresh()->is_active)->toBeTruthy();

    forgetSession();
    $this->withToken($token)->getJson('/api/admin/auth/me')->assertUnauthorized();
});

it('deletes an admin', function () {
    $admin = adminWith(['admins.delete']);
    $target = Admin::factory()->create();

    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/admins/{$target->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Admin deleted successfully.');

    expect(Admin::find($target->id))->toBeNull();
});

it('returns 404 for an unknown admin', function () {
    $admin = adminWith(['admins.view']);

    $this->actingAs($admin, 'admin')->getJson('/api/admin/admins/999')
        ->assertNotFound()
        ->assertJsonPath('message', 'Admin not found.');
});

it('requires the matching permission for each action', function (string $method, string $uri) {
    $admin = adminWith();
    Admin::factory()->create();

    $this->actingAs($admin, 'admin')->json($method, $uri)->assertForbidden();
})->with([
    'index' => ['GET', '/api/admin/admins'],
    'store' => ['POST', '/api/admin/admins'],
    'show' => ['GET', '/api/admin/admins/2'],
    'update' => ['PUT', '/api/admin/admins/2'],
    'destroy' => ['DELETE', '/api/admin/admins/2'],
    'activate' => ['POST', '/api/admin/admins/2/activate'],
    'deactivate' => ['POST', '/api/admin/admins/2/deactivate'],
    'end sessions' => ['POST', '/api/admin/admins/2/end-sessions'],
    'set password' => ['PUT', '/api/admin/admins/2/password'],
]);

it('requires a signed-in admin', function () {
    $this->getJson('/api/admin/admins')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});
