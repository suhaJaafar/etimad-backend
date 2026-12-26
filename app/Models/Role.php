<?php

namespace App\Models;

use App\GuardEnum;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * The package's role, plus a lock: a locked role (Super Admin) passes every permission check and can't be changed or deleted.
 */
class Role extends SpatieRole
{
    use Auditable, HasFactory;

    public function scopeForGuard($query, $guard = null)
    {
        if (! $guard) {
            return $query;
        }

        return $query->where($this->qualifyColumn('guard_name'), $guard instanceof GuardEnum ? $guard->value : $guard);
    }

    /**
     * Apply the view rule to permission names: create, edit or delete also grants view,
     * and removing view from a module the role could view removes the module's other actions.
     */
    public function applyViewRule(array $names)
    {
        $current = $this->permissions->pluck('name');
        $result = [];

        foreach (collect($names)->groupBy(fn (string $name) => Str::before($name, '.')) as $module => $moduleNames) {
            if ($current->contains("{$module}.view") && ! $moduleNames->contains("{$module}.view")) {
                continue;
            }

            $result = [...$result, ...$moduleNames, "{$module}.view"];
        }

        return array_values(array_unique($result));
    }
}
