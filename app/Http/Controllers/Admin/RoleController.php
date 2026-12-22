<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Roles\Actions\CreateRole;
use App\Domain\Roles\Actions\DeleteRole;
use App\Domain\Roles\Actions\UpdateRole;
use App\Domain\Roles\Queries\FindRole;
use App\Domain\Roles\Queries\ListRoles;
use App\Enums\Guard;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use Illuminate\Http\JsonResponse;

/**
 * The admin team's roles and the permissions they grant.
 */
class RoleController extends Controller
{
    private const Guard GUARD = Guard::Admin;

    public function __construct()
    {
        $this->middleware('permission:roles.view')->only(['index', 'show']);
        $this->middleware('permission:roles.create')->only('store');
        $this->middleware('permission:roles.edit')->only('update');
        $this->middleware('permission:roles.delete')->only('destroy');
    }

    public function index(ListRoles $listRoles): JsonResponse
    {
        return $this->success(RoleResource::collection($listRoles->handle(self::GUARD)));
    }

    public function store(StoreRoleRequest $request, CreateRole $createRole): JsonResponse
    {
        $role = $createRole->handle(self::GUARD, $request->validated());

        return $this->success(new RoleResource($role->load('permissions')->loadCount('users')), __('Role created successfully.'), 201);
    }

    public function show(string $id, FindRole $findRole): JsonResponse
    {
        return $this->success(new RoleResource($findRole->handle(self::GUARD, $id)->load('permissions')->loadCount('users')));
    }

    public function update(UpdateRoleRequest $request, string $id, FindRole $findRole, UpdateRole $updateRole): JsonResponse
    {
        $role = $updateRole->handle($findRole->handle(self::GUARD, $id), $request->validated());

        return $this->success(new RoleResource($role->load('permissions')->loadCount('users')), __('Role updated successfully.'));
    }

    public function destroy(string $id, FindRole $findRole, DeleteRole $deleteRole): JsonResponse
    {
        $deleteRole->handle($findRole->handle(self::GUARD, $id));

        return $this->success(message: __('Role deleted successfully.'));
    }
}
