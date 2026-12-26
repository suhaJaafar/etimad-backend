<?php

use App\Models\Admin;
use App\Models\Role;
use Database\Seeders\AdminRoleSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed([PermissionSeeder::class, AdminRoleSeeder::class]);
});

it('creates the owner with the locked Super Admin role', function () {
    $this->artisan('admin:create-owner', ['name' => 'Suha', 'email' => 'owner@etimad.test', '--password' => 'secret123'])
        ->expectsOutputToContain('The admin owner was created.')
        ->assertSuccessful();

    $owner = Admin::firstWhere('email', 'owner@etimad.test');

    expect($owner->name)->toBe('Suha')
        ->and(Hash::check('secret123', $owner->password))->toBeTrue()
        ->and($owner->isOwner())->toBeTrue();
});

it('asks for the password when it is omitted', function () {
    $this->artisan('admin:create-owner', ['name' => 'Suha', 'email' => 'owner@etimad.test'])
        ->expectsQuestion('Password', 'secret123')
        ->assertSuccessful();

    expect(Hash::check('secret123', Admin::firstWhere('email', 'owner@etimad.test')->password))->toBeTrue();
});

it('gives the role to an existing admin and reactivates them without changing their password', function () {
    $admin = Admin::factory()->inactive()->create(['email' => 'owner@etimad.test']);
    $admin->assignRole(Role::factory()->create());

    $this->artisan('admin:create-owner', ['name' => 'Ignored', 'email' => 'owner@etimad.test'])
        ->expectsOutputToContain('already had an admin account')
        ->assertSuccessful();

    $admin->refresh();

    expect($admin->is_active)->toBeTruthy()
        ->and($admin->isOwner())->toBeTrue()
        ->and($admin->roles)->toHaveCount(1)
        ->and(Hash::check('password', $admin->password))->toBeTrue()
        ->and(Admin::count())->toBe(1);
});

it('rejects a weak password or a malformed email', function () {
    $this->artisan('admin:create-owner', ['name' => 'Suha', 'email' => 'not-an-email', '--password' => 'secret123'])->assertFailed();
    $this->artisan('admin:create-owner', ['name' => 'Suha', 'email' => 'owner@etimad.test', '--password' => 'short'])->assertFailed();

    expect(Admin::count())->toBe(0);
});

it('fails when the admin roles are not seeded', function () {
    Role::query()->delete();

    $this->artisan('admin:create-owner', ['name' => 'Suha', 'email' => 'owner@etimad.test', '--password' => 'secret123'])
        ->expectsOutputToContain('The admin roles are missing.')
        ->assertFailed();
});
