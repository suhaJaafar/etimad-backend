<?php

namespace App\Http\Modules\Permissions\Queries;

use App\GuardEnum;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

class ListMyPermissionsQuery
{
    /**
     * The permissions of the account's guard that it passes, so the frontend can show or hide parts of the UI.
     *
     * @return Collection<int, string>
     */
    public function execute(Admin|User $account): Collection
    {
        return Permission::query()->where('guard_name', GuardEnum::of($account)->value)
            ->orderBy('id')
            ->pluck('name')
            ->filter(fn (string $permission) => $account->can($permission))
            ->values();
    }
}
