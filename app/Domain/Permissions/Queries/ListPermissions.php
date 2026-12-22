<?php

namespace App\Domain\Permissions\Queries;

use App\Enums\Guard;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

class ListPermissions
{
    /**
     * Every permission a role of the guard can grant, for the role editor.
     *
     * @return Collection<int, string>
     */
    public function handle(Guard $guard): Collection
    {
        return Permission::query()->where('guard_name', $guard->value)->orderBy('id')->pluck('name');
    }
}
