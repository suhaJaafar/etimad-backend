<?php

namespace App\Http\Modules\Roles\Queries;

use App\GuardEnum;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

class ListRolesQuery
{
    /**
     * The guard's roles with their permissions and account counts.
     *
     * @return Collection<int, Role>
     */
    public function execute(GuardEnum $guard): Collection
    {
        return Role::query()->forGuard($guard)
            ->with('permissions')
            ->withCount('users')
            ->orderBy('id')
            ->get();
    }
}
