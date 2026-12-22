<?php

use App\Models\Activity;
use App\Models\Admin;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

dataset('accounts', [
    'user' => [fn () => User::factory()->create(), 'user'],
    'admin' => [fn () => Admin::factory()->create(), 'admin'],
]);

/**
 * @return array<string, string>
 */
function loginPayload(string $email, string $password = 'password'): array
{
    return ['email' => $email, 'password' => $password, 'device_name' => 'iPhone 15'];
}

it('signs in with email and password and logs it', function (Admin|User $account, string $guard) {
    $token = $this->postJson("/api/{$guard}/auth/login", loginPayload($account->email))
        ->assertOk()
        ->assertJsonPath('message', 'Logged in successfully.')
        ->assertJsonPath('data.user', ['id' => $account->id, 'name' => $account->name, 'email' => $account->email])
        ->json('data.token');

    $this->withToken($token)->getJson("/api/{$guard}/auth/me")->assertOk()->assertJsonPath('data.email', $account->email);

    expect($account->tokens()->sole()->name)->toBe('iPhone 15')
        ->and(Activity::latest('id')->first())
        ->description->toBe("{$account->getMorphClass()}.logged_in")
        ->causer_type->toBe($account->getMorphClass())
        ->causer_id->toBe($account->id);
})->with('accounts');

it('rejects a wrong password without issuing a token', function (Admin|User $account, string $guard) {
    $this->postJson("/api/{$guard}/auth/login", loginPayload($account->email, 'wrong-password'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['password' => 'The password is incorrect.']);

    expect($account->tokens()->count())->toBe(0);
})->with('accounts');

it('rejects an email that is not registered', function () {
    $this->postJson('/api/user/auth/login', loginPayload('nobody@example.com'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'This email is not registered.']);
});

it('rejects an invalid sign-in payload', function (array $overrides, string $field) {
    $this->postJson('/api/user/auth/login', [...loginPayload('user@example.com'), ...$overrides])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'with a malformed email' => [['email' => 'not-an-email'], 'email'],
    'without a password' => [['password' => ''], 'password'],
    'without a device name' => [['device_name' => ''], 'device_name'],
]);

it('looks the email up only in the table of its own guard', function () {
    $user = User::factory()->create();

    $this->postJson('/api/admin/auth/login', loginPayload($user->email))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'This email is not registered.']);
});

it('refuses a deactivated account at login and on its existing tokens', function (Admin|User $account, string $guard) {
    $token = $account->createToken('phone')->plainTextToken;
    $account->forceFill(['is_active' => false])->save();

    $this->postJson("/api/{$guard}/auth/login", loginPayload($account->email))
        ->assertForbidden()
        ->assertJsonPath('message', 'This account is deactivated.');

    $this->withToken($token)->getJson("/api/{$guard}/auth/me")->assertUnauthorized();
})->with('accounts');

it('limits sign-in attempts per minute', function () {
    $user = User::factory()->create();

    foreach (range(1, 10) as $attempt) {
        $this->postJson('/api/user/auth/login', loginPayload($user->email, 'wrong-password'))->assertUnprocessable();
    }

    $this->postJson('/api/user/auth/login', loginPayload($user->email, 'wrong-password'))->assertTooManyRequests();
});

it('rejects a token of the other guard', function () {
    $user = User::factory()->create();

    $this->withToken($user->createToken('phone')->plainTextToken)->getJson('/api/admin/auth/me')->assertUnauthorized();
});

it('signs out by revoking the token of the session only', function (Admin|User $account, string $guard) {
    $token = $account->createToken('phone')->plainTextToken;
    $account->createToken('tablet');

    $this->withToken($token)->postJson("/api/{$guard}/auth/logout")
        ->assertOk()
        ->assertJsonPath('message', 'Logged out successfully.');

    expect($account->tokens()->pluck('name')->all())->toBe(['tablet']);

    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson("/api/{$guard}/auth/me")->assertUnauthorized();
})->with('accounts');

it('registers an applicant and signs them in', function () {
    $payload = ['name' => 'Suha', 'email' => 'suha@example.com', 'phone' => '07701234567', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'device_name' => 'iPhone 15'];

    $token = $this->postJson('/api/user/auth/register', $payload)
        ->assertCreated()
        ->assertJsonPath('message', 'Registered successfully.')
        ->assertJsonPath('data.user.email', 'suha@example.com')
        ->json('data.token');

    $user = User::firstWhere('email', 'suha@example.com');

    expect(Hash::check('secret123', $user->password))->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and(Activity::where('description', 'user.registered')->sole()->causer_id)->toBe($user->id);

    $this->withToken($token)->getJson('/api/user/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);
});

it('rejects an invalid registration payload', function (array $overrides, string $field) {
    User::factory()->create(['email' => 'taken@example.com']);

    $payload = ['name' => 'Suha', 'email' => 'suha@example.com', 'phone' => '07701234567', 'password' => 'secret123', 'password_confirmation' => 'secret123', 'device_name' => 'iPhone 15'];

    $this->postJson('/api/user/auth/register', [...$payload, ...$overrides])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'with a taken email' => [['email' => 'taken@example.com'], 'email'],
    'with a short password' => [['password' => 'abc1', 'password_confirmation' => 'abc1'], 'password'],
    'with a password without numbers' => [['password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'], 'password'],
    'with a mismatched confirmation' => [['password_confirmation' => 'other1234'], 'password'],
]);

it('has no registration for admins', function () {
    $this->postJson('/api/admin/auth/register', [])->assertNotFound();
});

it('changes the password and signs out the other devices', function (Admin|User $account, string $guard) {
    $token = $account->createToken('phone')->plainTextToken;
    $account->createToken('tablet');

    $this->withToken($token)->putJson("/api/{$guard}/auth/password", ['current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
        ->assertOk()
        ->assertJsonPath('message', 'Password changed successfully.');

    expect(Hash::check('newpass123', $account->fresh()->password))->toBeTrue()
        ->and($account->tokens()->pluck('name')->all())->toBe(['phone'])
        ->and(Activity::where('description', "{$account->getMorphClass()}.password_changed")->exists())->toBeTrue();
})->with('accounts');

it('refuses to change the password when the current one is wrong', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'user')->putJson('/api/user/auth/password', ['current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['current_password' => 'The current password is incorrect.']);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('emails a reset link that points at the frontend page of the guard', function (Admin|User $account, string $guard, string $path) {
    Notification::fake();
    config(['app.frontend_url' => 'https://app.etimad.test']);

    $this->postJson("/api/{$guard}/auth/forgot-password", ['email' => $account->email])
        ->assertOk()
        ->assertJsonPath('message', 'A password reset link was sent to your email.');

    Notification::assertSentTo($account, ResetPassword::class, function (ResetPassword $notification) use ($account, $path) {
        $url = $notification->toMail($account)->actionUrl;

        return str_starts_with($url, "https://app.etimad.test{$path}?token=") && str_contains($url, 'email='.urlencode($account->email));
    });
})->with([
    'user' => [fn () => User::factory()->create(), 'user', '/reset-password'],
    'admin' => [fn () => Admin::factory()->create(), 'admin', '/admin/reset-password'],
]);

it('refuses a reset link for an unregistered or deactivated email', function () {
    Notification::fake();
    $inactive = Admin::factory()->inactive()->create();

    $this->postJson('/api/admin/auth/forgot-password', ['email' => 'nobody@example.com'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'This email is not registered.']);

    $this->postJson('/api/admin/auth/forgot-password', ['email' => $inactive->email])->assertForbidden();

    Notification::assertNothingSent();
});

it('resets the password with the emailed token and signs out every device', function (Admin|User $account, string $guard) {
    $account->createToken('phone');
    $token = Password::broker($guard === 'admin' ? 'admins' : 'users')->createToken($account);

    $this->postJson("/api/{$guard}/auth/reset-password", ['token' => $token, 'email' => $account->email, 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
        ->assertOk()
        ->assertJsonPath('message', 'Password reset successfully.');

    expect(Hash::check('newpass123', $account->fresh()->password))->toBeTrue()
        ->and($account->tokens()->count())->toBe(0)
        ->and(Activity::where('description', "{$account->getMorphClass()}.password_reset")->exists())->toBeTrue();

    $this->postJson("/api/{$guard}/auth/login", loginPayload($account->email, 'newpass123'))->assertOk();
})->with('accounts');

it('rejects an invalid reset token', function () {
    $user = User::factory()->create();

    $this->postJson('/api/user/auth/reset-password', ['token' => 'bogus', 'email' => $user->email, 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email' => 'This password reset token is invalid.']);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('keeps the reset tokens of admins and users apart', function () {
    $user = User::factory()->create(['email' => 'same@example.com']);
    Admin::factory()->create(['email' => 'same@example.com']);
    $token = Password::broker('users')->createToken($user);

    $this->postJson('/api/admin/auth/reset-password', ['token' => $token, 'email' => 'same@example.com', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
        ->assertUnprocessable();
});

it('shows the signed-in account with its roles', function () {
    $this->seed(PermissionSeeder::class);
    $admin = adminWith(['roles.view']);

    $this->actingAs($admin, 'admin')->getJson('/api/admin/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $admin->id)
        ->assertJsonPath('data.is_owner', false)
        ->assertJsonPath('data.role.name', $admin->roles->first()->name)
        ->assertJsonMissingPath('data.password');
});
