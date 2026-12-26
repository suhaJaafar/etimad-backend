<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;

/**
 * A back-office staff member (registration officers, field inspectors, the approver): signs in with email and password
 * through the "admin" guard (JWT). What each one may do comes from their role.
 */
#[Fillable(['name', 'email', 'password', 'is_active', 'tokens_invalidated_at'])]
#[Hidden(['password', 'remember_token'])]
class Admin extends Authenticatable implements JWTSubject
{
    use Auditable, HasFactory, HasRoles, Notifiable;

    protected string $guard_name = 'admin';

    public function isOwner()
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('is_locked', true);
        }

        return $this->roles()->where('is_locked', true)->exists();
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }
}
