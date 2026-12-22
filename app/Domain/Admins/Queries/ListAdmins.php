<?php

namespace App\Domain\Admins\Queries;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Collection;

class ListAdmins
{
    /**
     * The admin team with their roles, filtered by role or searched by name and email.
     *
     * @param  array{role_id?: int|string|null, search?: string|null}  $filters
     * @return Collection<int, Admin>
     */
    public function handle(array $filters): Collection
    {
        return Admin::with('roles')
            ->when($filters['role_id'] ?? null, fn ($query, $roleId) => $query->role((int) $roleId))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query
                ->where(fn ($match) => $match->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%")))
            ->orderBy('id')
            ->get();
    }
}
