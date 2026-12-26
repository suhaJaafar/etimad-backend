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
 * An applicant: the person who signs a company or an office up for accreditation and follows its file.
 * Signs in with email and password through the "user" guard (JWT).
 */
#[Fillable(['name', 'email', 'phone', 'password', 'is_active', 'tokens_invalidated_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements JWTSubject
{
    use Auditable, HasFactory, HasRoles, Notifiable;

    protected string $guard_name = 'user';

    public function application()
    {
        return $this->hasOne(Application::class);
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
