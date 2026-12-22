<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * A back-office staff member (registration officers, field inspectors, the approver): signs in with email and password
 * through the "admin" guard. What each one may do comes from their role.
 */
#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class Admin extends Authenticatable
{
    /** @use HasFactory<AdminFactory> */
    use Auditable, HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected string $guard_name = 'admin';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Whether the admin holds the locked Super Admin role. Reads the roles when the query loaded them.
     */
    public function isOwner(): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('is_locked', true);
        }

        return $this->roles()->where('is_locked', true)->exists();
    }
}
