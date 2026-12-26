<?php

namespace App\Http\Controllers\Admin;

use App\GuardEnum;
use App\Http\Controllers\Controller;
use App\Http\Modules\Roles\Actions\CreateRoleAction;
use App\Http\Modules\Roles\Actions\DeleteRoleAction;
use App\Http\Modules\Roles\Actions\UpdateRoleAction;
use App\Http\Modules\Roles\DTOs\CreateRoleData;
use App\Http\Modules\Roles\DTOs\UpdateRoleData;
use App\Http\Modules\Roles\Queries\FindRoleByIdQuery;
use App\Http\Modules\Roles\Queries\ListRolesQuery;
use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin team's roles and the permissions they grant.
 */
class RoleController extends Controller
{
    private const GuardEnum GUARD = GuardEnum::Admin;

    public function __construct(
        private readonly ListRolesQuery $listRolesQuery,
        private readonly FindRoleByIdQuery $findRoleByIdQuery,
        private readonly CreateRoleAction $createRoleAction,
        private readonly UpdateRoleAction $updateRoleAction,
        private readonly DeleteRoleAction $deleteRoleAction,
    ) {
        $this->middleware('permission:roles.view')->only(['index', 'show']);
        $this->middleware('permission:roles.create')->only('store');
        $this->middleware('permission:roles.edit')->only('update');
        $this->middleware('permission:roles.delete')->only('destroy');
    }

    public function index()
    {
        return RoleResource::collection($this->listRolesQuery->execute(self::GUARD));
    }

    public function store(StoreRoleRequest $request)
    {
        $role = $this->createRoleAction->execute(self::GUARD, CreateRoleData::fromArray($request->validated()));

        return response()->json(['message' => __('Role created successfully.'), 'data' => new RoleResource($role->load('permissions')->loadCount('users'))], Response::HTTP_CREATED);
    }

    public function show(int $id)
    {
        $role = $this->findRoleByIdQuery->execute(self::GUARD, $id);

        return response()->json(new RoleResource($role->load('permissions')->loadCount('users')));
    }

    public function update(UpdateRoleRequest $request, int $id)
    {
        $role = $this->findRoleByIdQuery->execute(self::GUARD, $id);
        $role = $this->updateRoleAction->execute($role, UpdateRoleData::fromArray($request->validated()));

        return response()->json(['message' => __('Role updated successfully.'), 'data' => new RoleResource($role->load('permissions')->loadCount('users'))]);
    }

    public function destroy(int $id)
    {
        $this->deleteRoleAction->execute($this->findRoleByIdQuery->execute(self::GUARD, $id));

        return response()->json(['message' => __('Role deleted successfully.')]);
    }
}
