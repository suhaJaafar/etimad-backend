<?php

namespace App\Domain\Roles\Queries;

use App\Enums\Guard;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

class ListRoles
{
    /**
     * The guard's roles with their permissions and account counts.
     *
     * @return Collection<int, Role>
     */
    public function handle(Guard $guard): Collection
    {
        return Role::query()->forGuard($guard)
            ->with('permissions')
            ->withCount('users')
            ->orderBy('id')
            ->get();
    }
}
