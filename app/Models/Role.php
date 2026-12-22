<?php

namespace App\Models;

use App\Enums\Guard;
use App\Models\Concerns\Auditable;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * The package's role, plus a lock: a locked role (Super Admin) passes every permission check and can't be changed or deleted.
 */
class Role extends SpatieRole
{
    /** @use HasFactory<RoleFactory> */
    use Auditable, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_locked' => 'boolean',
        ];
    }

    /**
     * Limit the query to the roles of one guard.
     */
    #[Scope]
    protected function forGuard(Builder $query, Guard $guard): void
    {
        $query->where($this->qualifyColumn('guard_name'), $guard->value);
    }

    /**
     * Apply the view rule to permission names: create, edit or delete also grants view,
     * and removing view from a module the role could view removes the module's other actions.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function applyViewRule(array $names): array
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
