<?php

use App\Models\Activity;
use App\Models\Application;
use App\Models\User;
use App\Notifications\ApplicationCompleted;
use Database\Seeders\PermissionSeeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('lists the users, searched by name, email and phone', function () {
    $admin = adminWith(['users.view']);
    $alice = User::factory()->create(['name' => 'Alice', 'email' => 'alice@example.com', 'phone' => '+9647722222222']);
    User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com', 'phone' => '+9647811111111']);

    $this->actingAs($admin, 'admin')->getJson('/api/admin/users')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.email', 'alice@example.com');

    $this->actingAs($admin, 'admin')->getJson('/api/admin/users?search=Ali')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $alice->id);

    // Phones are stored as +9647..., so the local form people type still finds them.
    $this->actingAs($admin, 'admin')->getJson('/api/admin/users?search=0772')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $alice->id);
});

it('creates an active user who can sign in', function () {
    $admin = adminWith(['users.create']);

    $id = $this->actingAs($admin, 'admin')->postJson('/api/admin/users', [
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'phone' => '0770 123 4567',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'User created successfully.')
        ->assertJsonPath('data.is_active', true)
        ->assertJsonPath('data.phone', '+9647701234567')
        ->assertJsonMissingPath('data.password')
        ->json('data.id');

    expect(Activity::where('subject_type', 'user')->where('subject_id', $id)->where('causer_id', $admin->id)->pluck('description')->all())->toContain('user.created');

    $this->postJson('/api/user/auth/login', ['email' => 'alice@example.com', 'password' => 'secret123'])->assertOk();
});

it('rejects a duplicate email or phone, a foreign phone or a weak password', function (array $payload, string $field) {
    User::factory()->create(['email' => 'taken@example.com', 'phone' => '+9647801111111']);
    $admin = adminWith(['users.create']);
    $valid = ['name' => 'Alice', 'email' => 'alice@example.com', 'phone' => '07709999999', 'password' => 'secret123', 'password_confirmation' => 'secret123'];

    $this->actingAs($admin, 'admin')->postJson('/api/admin/users', [...$valid, ...$payload])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'duplicate email' => [['email' => 'taken@example.com'], 'email'],
    'duplicate phone, written differently' => [['phone' => '0780 111 1111'], 'phone'],
    'foreign phone' => [['phone' => '+447700900123'], 'phone'],
    'weak password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'unconfirmed password' => [['password_confirmation' => 'other1234'], 'password'],
]);

it('updates a user, keeping the email and phone unique', function () {
    $admin = adminWith(['users.edit']);
    $user = User::factory()->create();
    User::factory()->create(['email' => 'taken@example.com', 'phone' => '+9647801111111']);

    $this->actingAs($admin, 'admin')->putJson("/api/admin/users/{$user->id}", ['name' => 'Renamed', 'email' => 'renamed@example.com', 'phone' => '07912345678'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Renamed')
        ->assertJsonPath('data.email', 'renamed@example.com')
        ->assertJsonPath('data.phone', '+9647912345678');

    $this->actingAs($admin, 'admin')->putJson("/api/admin/users/{$user->id}", ['email' => 'taken@example.com', 'phone' => '07801111111'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'phone']);
});

it('deactivates a user, ending their sessions, and activates them again', function () {
    $admin = adminWith(['users.edit']);
    $user = User::factory()->create();
    $token = JWTAuth::fromUser($user);

    $this->actingAs($admin, 'admin')->postJson("/api/admin/users/{$user->id}/deactivate")
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    forgetSession();

    $this->withToken($token)->getJson('/api/user/auth/me')->assertUnauthorized();

    $this->withoutToken()->actingAs($admin, 'admin')->postJson("/api/admin/users/{$user->id}/activate")
        ->assertOk()
        ->assertJsonPath('data.is_active', true);
});

it('sets a new password for a user and signs them out everywhere', function () {
    $admin = adminWith(['users.edit']);
    $user = User::factory()->create();
    $token = JWTAuth::fromUser($user);

    $this->actingAs($admin, 'admin')->putJson("/api/admin/users/{$user->id}/password", ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])
        ->assertOk()
        ->assertJsonPath('message', 'Password set successfully.');

    expect(Hash::check('newpass123', $user->fresh()->password))->toBeTrue();

    forgetSession();

    $this->withToken($token)->getJson('/api/user/auth/me')->assertUnauthorized();
});

it('ends every session of a user', function () {
    $admin = adminWith(['users.edit']);
    $user = User::factory()->create();
    $token = JWTAuth::fromUser($user);

    $this->actingAs($admin, 'admin')->postJson("/api/admin/users/{$user->id}/end-sessions")
        ->assertOk()
        ->assertJsonPath('message', 'The user was signed out of every device.');

    expect(Activity::where('subject_type', 'user')->where('subject_id', $user->id)->pluck('description')->all())->toContain('user.sessions_ended');

    forgetSession();

    $this->withToken($token)->getJson('/api/user/auth/me')->assertUnauthorized();
});

it('deletes a user', function () {
    $admin = adminWith(['users.delete']);
    $user = User::factory()->create();

    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/users/{$user->id}")
        ->assertOk()
        ->assertJsonPath('message', 'User deleted successfully.');

    expect(User::find($user->id))->toBeNull();
});

it('deletes a user\'s notifications with them, and keeps their application without an account', function () {
    $admin = adminWith(['users.delete']);
    $application = Application::factory()->submitted()->create();
    $application->user->notifyNow(new ApplicationCompleted($application));

    $this->actingAs($admin, 'admin')->deleteJson("/api/admin/users/{$application->user_id}")->assertOk();

    expect(DatabaseNotification::count())->toBe(0)
        ->and($application->fresh()->user_id)->toBeNull();
});

it('returns 404 for an unknown user', function () {
    $admin = adminWith(['users.view']);

    $this->actingAs($admin, 'admin')->getJson('/api/admin/users/999')
        ->assertNotFound()
        ->assertJsonPath('message', 'User not found.');
});

it('requires the matching permission for each action', function (string $method, string $uri) {
    $admin = adminWith();
    User::factory()->create();

    $this->actingAs($admin, 'admin')->json($method, $uri)->assertForbidden();
})->with([
    'index' => ['GET', '/api/admin/users'],
    'store' => ['POST', '/api/admin/users'],
    'show' => ['GET', '/api/admin/users/1'],
    'update' => ['PUT', '/api/admin/users/1'],
    'destroy' => ['DELETE', '/api/admin/users/1'],
    'activate' => ['POST', '/api/admin/users/1/activate'],
    'deactivate' => ['POST', '/api/admin/users/1/deactivate'],
    'end sessions' => ['POST', '/api/admin/users/1/end-sessions'],
    'set password' => ['PUT', '/api/admin/users/1/password'],
]);

it('requires a signed-in admin', function () {
    $this->getJson('/api/admin/users')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});
