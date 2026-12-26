<?php

namespace App\Http\Modules\Admins\Queries;

use App\Http\Modules\Admins\DTOs\AdminListData;
use App\Models\Admin;
use Illuminate\Database\Eloquent\Collection;

class ListAdminsQuery
{
    /**
     * The admin team with their roles, filtered by role or searched by name and email.
     *
     * @return Collection<int, Admin>
     */
    public function execute(AdminListData $filters): Collection
    {
        return Admin::with('roles')
            ->when($filters->roleId, fn ($query, $roleId) => $query->role($roleId))
            ->when($filters->search !== '', fn ($query) => $query
                ->where(fn ($match) => $match->whereLike('name', "%{$filters->search}%")->orWhereLike('email', "%{$filters->search}%")))
            ->orderBy('id')
            ->get();
    }
}
