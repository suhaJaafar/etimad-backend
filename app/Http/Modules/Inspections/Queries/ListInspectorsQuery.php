<?php

namespace App\Http\Modules\Inspections\Queries;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ListInspectorsQuery
{
    /**
     * The staff a visit can be given to, by name: the active ones who can file reports, the Super Admin included.
     *
     * @return Collection<int, Admin>
     */
    public function execute(): Collection
    {
        return Admin::query()
            ->where('is_active', true)
            ->where(fn (Builder $staff) => $staff
                ->permission('inspections.report')
                ->orWhereHas('roles', fn (Builder $roles) => $roles->where('is_locked', true)))
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name']);
    }
}
