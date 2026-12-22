<?php

namespace App\Enums;

use App\Models\Admin;
use App\Models\User;

/**
 * The Sanctum guards accounts sign in with. Each guard has its own table, routes prefix, roles and password broker.
 */
enum Guard: string
{
    case Admin = 'admin';
    case User = 'user';

    /**
     * The guard the account authenticates with.
     */
    public static function of(Admin|User $account): self
    {
        return $account instanceof Admin ? self::Admin : self::User;
    }

    /**
     * The Eloquent model behind the guard.
     *
     * @return class-string<Admin|User>
     */
    public function model(): string
    {
        return match ($this) {
            self::Admin => Admin::class,
            self::User => User::class,
        };
    }

    /**
     * The password broker (config/auth.php "passwords") that resets this guard's passwords.
     */
    public function passwordBroker(): string
    {
        return match ($this) {
            self::Admin => 'admins',
            self::User => 'users',
        };
    }

    /**
     * The frontend path of the reset-password page, where the emailed link points.
     */
    public function resetPasswordPath(): string
    {
        return match ($this) {
            self::Admin => '/admin/reset-password',
            self::User => '/reset-password',
        };
    }
}
