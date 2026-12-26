<?php

namespace App\Http\Modules\Permissions\Queries;

use App\GuardEnum;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

class ListPermissionsQuery
{
    /**
     * Every permission a role of the guard can grant, for the role editor.
     *
     * @return Collection<int, string>
     */
    public function execute(GuardEnum $guard): Collection
    {
        return Permission::query()->where('guard_name', $guard->value)->orderBy('id')->pluck('name');
    }
}
