<?php

use App\Models\User;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function registrationPayload(array $overrides = []): array
{
    return [
        'name' => 'Suha',
        'email' => 'suha@example.com',
        'phone' => '0770 123 4567',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        'device_name' => 'iPhone',
        ...$overrides,
    ];
}

it('registers with the phone in any format and stores it in one shape', function () {
    $this->postJson('/api/user/auth/register', registrationPayload())->assertCreated();

    $user = User::firstWhere('email', 'suha@example.com');

    expect($user->phone)->toBe('+9647701234567');

    $this->actingAs($user, 'user')->getJson('/api/user/auth/me')
        ->assertOk()
        ->assertJsonPath('data.phone', '+9647701234567')
        ->assertJsonMissingPath('data.password');
});

it('rejects a missing, foreign or used phone', function (array $overrides) {
    User::factory()->create(['phone' => '+9647801111111']);

    $this->postJson('/api/user/auth/register', registrationPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('phone');
})->with([
    'no phone' => [['phone' => null]],
    'foreign phone' => [['phone' => '+447700900123']],
    'used phone, written differently' => [['phone' => '07801111111']],
]);

it('updates the name and phone of the signed-in user', function () {
    $user = User::factory()->create(['phone' => '+9647701234567']);

    $this->actingAs($user, 'user')->putJson('/api/user/auth/profile', ['name' => 'Renamed', 'phone' => '07912345678'])
        ->assertOk()
        ->assertJsonPath('message', 'Profile updated successfully.')
        ->assertJsonPath('data.name', 'Renamed')
        ->assertJsonPath('data.phone', '+9647912345678');

    // The phone stays unique, but the user's own number is fine to resend.
    User::factory()->create(['phone' => '+9647700000000']);
    $this->actingAs($user, 'user')->putJson('/api/user/auth/profile', ['phone' => '+9647700000000'])->assertUnprocessable()->assertJsonValidationErrors('phone');
    $this->actingAs($user, 'user')->putJson('/api/user/auth/profile', ['phone' => '+9647912345678'])->assertOk();
});

it('keeps the email out of the profile update', function () {
    $user = User::factory()->create(['email' => 'suha@example.com']);

    $this->actingAs($user, 'user')->putJson('/api/user/auth/profile', ['email' => 'other@example.com'])->assertOk();

    expect($user->fresh()->email)->toBe('suha@example.com');
});

it('requires a signed-in user', function () {
    $this->putJson('/api/user/auth/profile', ['name' => 'Renamed'])
        ->assertUnauthorized()
        ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.', 'errors' => null]);
});
