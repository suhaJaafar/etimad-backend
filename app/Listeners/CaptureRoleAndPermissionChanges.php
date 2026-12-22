<?php

namespace App\Listeners;

use App\Models\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\Models\Permission;

/**
 * Logs role and permission changes, since the permission package's link tables fire no model events.
 */
class CaptureRoleAndPermissionChanges
{
    public function handlePermissionsDetached(PermissionDetachedEvent $event): void
    {
        $this->log($event->model, ['old' => ['permissions' => $this->names(Permission::class, $event->permissionsOrIds)]]);
    }

    public function handlePermissionsAttached(PermissionAttachedEvent $event): void
    {
        $this->log($event->model, ['attributes' => ['permissions' => $this->names(Permission::class, $event->permissionsOrIds)]]);
    }

    public function handleRolesDetached(RoleDetachedEvent $event): void
    {
        $this->log($event->model, ['old' => ['roles' => $this->names(Role::class, $event->rolesOrIds)]]);
    }

    public function handleRolesAttached(RoleAttachedEvent $event): void
    {
        $this->log($event->model, ['attributes' => ['roles' => $this->names(Role::class, $event->rolesOrIds)]]);
    }

    /**
     * @param  array<string, array<string, list<string>>>  $changes
     */
    private function log(Model $model, array $changes): void
    {
        activity()
            ->performedOn($model)
            ->event('updated')
            ->withChanges($changes)
            ->log("{$model->getMorphClass()}.updated");
    }

    /**
     * The package sends models in some events and ids in others.
     *
     * @param  class-string<Model>  $model
     * @return list<string>
     */
    private function names(string $model, mixed $modelsOrIds): array
    {
        $ids = Collection::wrap($modelsOrIds)->map(fn (mixed $item) => $item instanceof Model ? $item->getKey() : $item);

        return $model::query()->whereKey($ids)->orderBy('id')->pluck('name')->all();
    }
}
