<?php

namespace App\Console\Commands;

use App\GuardEnum;
use App\Models\Admin;
use App\Models\Role;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('admin:create-owner
    {name : The owner\'s name}
    {email : The owner\'s email}
    {--password= : The owner\'s password; asked for when the admin is new and it is omitted}')]
#[Description('Create the first admin with the locked Super Admin role, or give that role to the admin who already has this email')]
class CreateAdminOwner extends Command
{
    /**
     * Execute the console command. Running it again for the same email changes nothing but the role,
     * so it is safe to run on every deployment.
     */
    public function handle(): int
    {
        $validator = Validator::make($this->arguments(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            return $this->failWith($validator->errors()->all());
        }

        $ownerRole = Role::query()->forGuard(GuardEnum::Admin)->firstWhere('is_locked', true);

        if (! $ownerRole) {
            return $this->failWith(['The admin roles are missing. Run "php artisan db:seed --force" first.']);
        }

        $existing = Admin::query()->firstWhere('email', $this->argument('email'));
        $password = null;

        if (! $existing) {
            $password = $this->option('password') ?? $this->secret('Password');
            $passwordValidator = Validator::make(['password' => $password], ['password' => ['required', 'string', Password::defaults()]]);

            if ($passwordValidator->fails()) {
                return $this->failWith($passwordValidator->errors()->all());
            }
        }

        $admin = DB::transaction(function () use ($existing, $ownerRole, $password): Admin {
            $admin = $existing ?? Admin::create(['name' => $this->argument('name'), 'email' => $this->argument('email'), 'password' => Hash::make($password)]);

            // The owner must be able to sign in, so an existing deactivated account is turned back on.
            $admin->update(['is_active' => true]);

            return $admin->syncRoles($ownerRole);
        });

        $this->info($existing
            ? 'This email already had an admin account; it now holds the Super Admin role.'
            : 'The admin owner was created.');
        $this->table(['Id', 'Name', 'Email', 'Role'], [[$admin->id, $admin->name, $admin->email, $ownerRole->name]]);

        return self::SUCCESS;
    }

    /**
     * Print the errors and fail.
     *
     * @param  list<string>  $errors
     */
    private function failWith(array $errors): int
    {
        foreach ($errors as $error) {
            $this->error($error);
        }

        return self::FAILURE;
    }
}
