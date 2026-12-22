<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounts\Actions\EndSessions;
use App\Domain\Accounts\Actions\SetPassword;
use App\Domain\Admins\Actions\ActivateAdmin;
use App\Domain\Admins\Actions\CreateAdmin;
use App\Domain\Admins\Actions\DeactivateAdmin;
use App\Domain\Admins\Actions\DeleteAdmin;
use App\Domain\Admins\Actions\UpdateAdmin;
use App\Domain\Admins\Queries\FindAdmin;
use App\Domain\Admins\Queries\ListAdmins;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexAdminRequest;
use App\Http\Requests\SetPasswordRequest;
use App\Http\Requests\StoreAdminRequest;
use App\Http\Requests\UpdateAdminRequest;
use App\Http\Resources\AdminResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The admin team: accounts that sign in through the admin guard, each with one role.
 */
class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:admins.view')->only(['index', 'show']);
        $this->middleware('permission:admins.create')->only('store');
        $this->middleware('permission:admins.edit')->only(['update', 'activate', 'deactivate', 'endSessions', 'setPassword']);
        $this->middleware('permission:admins.delete')->only('destroy');
    }

    public function index(IndexAdminRequest $request, ListAdmins $listAdmins): JsonResponse
    {
        return $this->success(AdminResource::collection($listAdmins->handle($request->validated())));
    }

    public function store(StoreAdminRequest $request, CreateAdmin $createAdmin): JsonResponse
    {
        $admin = $createAdmin->handle($request->safe()->only(['name', 'email', 'password']), (int) $request->validated('role_id'));

        return $this->success(new AdminResource($admin->load('roles')), __('Admin created successfully.'), 201);
    }

    public function show(string $id, FindAdmin $findAdmin): JsonResponse
    {
        return $this->success(new AdminResource($findAdmin->handle($id)->load('roles')));
    }

    public function update(UpdateAdminRequest $request, string $id, FindAdmin $findAdmin, UpdateAdmin $updateAdmin): JsonResponse
    {
        $admin = $updateAdmin->handle(
            $findAdmin->handle($id),
            $request->safe()->only(['name', 'email']),
            $request->has('role_id') ? (int) $request->validated('role_id') : null,
        );

        return $this->success(new AdminResource($admin->load('roles')), __('Admin updated successfully.'));
    }

    public function activate(string $id, FindAdmin $findAdmin, ActivateAdmin $activateAdmin): JsonResponse
    {
        $admin = $activateAdmin->handle($findAdmin->handle($id));

        return $this->success(new AdminResource($admin->load('roles')), __('Admin activated successfully.'));
    }

    public function deactivate(Request $request, string $id, FindAdmin $findAdmin, DeactivateAdmin $deactivateAdmin): JsonResponse
    {
        $admin = $deactivateAdmin->handle($findAdmin->handle($id), $request->user());

        return $this->success(new AdminResource($admin->load('roles')), __('Admin deactivated successfully.'));
    }

    public function endSessions(string $id, FindAdmin $findAdmin, EndSessions $endSessions): JsonResponse
    {
        $endSessions->handle($findAdmin->handle($id));

        return $this->success(message: __('The admin was signed out of every device.'));
    }

    public function setPassword(SetPasswordRequest $request, string $id, FindAdmin $findAdmin, SetPassword $setPassword): JsonResponse
    {
        $setPassword->handle($findAdmin->handle($id), $request->validated('password'));

        return $this->success(message: __('Password set successfully.'));
    }

    public function destroy(Request $request, string $id, FindAdmin $findAdmin, DeleteAdmin $deleteAdmin): JsonResponse
    {
        $deleteAdmin->handle($findAdmin->handle($id), $request->user());

        return $this->success(message: __('Admin deleted successfully.'));
    }
}
