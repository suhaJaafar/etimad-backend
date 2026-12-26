<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Modules\Accounts\Actions\EndSessionsAction;
use App\Http\Modules\Accounts\Actions\SetPasswordAction;
use App\Http\Modules\Accounts\DTOs\SetPasswordData;
use App\Http\Modules\Admins\Actions\ActivateAdminAction;
use App\Http\Modules\Admins\Actions\CreateAdminAction;
use App\Http\Modules\Admins\Actions\DeactivateAdminAction;
use App\Http\Modules\Admins\Actions\DeleteAdminAction;
use App\Http\Modules\Admins\Actions\UpdateAdminAction;
use App\Http\Modules\Admins\DTOs\AdminListData;
use App\Http\Modules\Admins\DTOs\CreateAdminData;
use App\Http\Modules\Admins\DTOs\UpdateAdminData;
use App\Http\Modules\Admins\Queries\FindAdminByIdQuery;
use App\Http\Modules\Admins\Queries\ListAdminsQuery;
use App\Http\Requests\IndexAdminRequest;
use App\Http\Requests\SetPasswordRequest;
use App\Http\Requests\StoreAdminRequest;
use App\Http\Requests\UpdateAdminRequest;
use App\Http\Resources\AdminResource;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin team: accounts that sign in through the admin guard, each with one role.
 */
class AdminController extends Controller
{
    public function __construct(
        private readonly ListAdminsQuery $listAdminsQuery,
        private readonly FindAdminByIdQuery $findAdminByIdQuery,
        private readonly CreateAdminAction $createAdminAction,
        private readonly UpdateAdminAction $updateAdminAction,
        private readonly ActivateAdminAction $activateAdminAction,
        private readonly DeactivateAdminAction $deactivateAdminAction,
        private readonly EndSessionsAction $endSessionsAction,
        private readonly SetPasswordAction $setPasswordAction,
        private readonly DeleteAdminAction $deleteAdminAction,
    ) {
        $this->middleware('permission:admins.view')->only(['index', 'show']);
        $this->middleware('permission:admins.create')->only('store');
        $this->middleware('permission:admins.edit')->only(['update', 'activate', 'deactivate', 'endSessions', 'setPassword']);
        $this->middleware('permission:admins.delete')->only('destroy');
    }

    public function index(IndexAdminRequest $request)
    {
        $admins = $this->listAdminsQuery->execute(AdminListData::fromArray($request->validated()));

        return AdminResource::collection($admins);
    }

    public function store(StoreAdminRequest $request)
    {
        $admin = $this->createAdminAction->execute(CreateAdminData::fromArray($request->validated()));

        return response()->json(['message' => __('Admin created successfully.'), 'data' => new AdminResource($admin->load('roles'))], Response::HTTP_CREATED);
    }

    public function show(int $id)
    {
        $admin = $this->findAdminByIdQuery->execute($id);

        return response()->json(new AdminResource($admin->load('roles')));
    }

    public function update(UpdateAdminRequest $request, int $id)
    {
        $admin = $this->findAdminByIdQuery->execute($id);
        $admin = $this->updateAdminAction->execute($admin, UpdateAdminData::fromArray($request->validated()));

        return response()->json(['message' => __('Admin updated successfully.'), 'data' => new AdminResource($admin->load('roles'))]);
    }

    public function activate(int $id)
    {
        $admin = $this->activateAdminAction->execute($this->findAdminByIdQuery->execute($id));

        return response()->json(['message' => __('Admin activated successfully.'), 'data' => new AdminResource($admin->load('roles'))]);
    }

    public function deactivate(Request $request, int $id)
    {
        $admin = $this->deactivateAdminAction->execute($this->findAdminByIdQuery->execute($id), $request->user());

        return response()->json(['message' => __('Admin deactivated successfully.'), 'data' => new AdminResource($admin->load('roles'))]);
    }

    public function endSessions(int $id)
    {
        $this->endSessionsAction->execute($this->findAdminByIdQuery->execute($id));

        return response()->json(['message' => __('The admin was signed out of every device.')]);
    }

    public function setPassword(SetPasswordRequest $request, int $id)
    {
        $this->setPasswordAction->execute($this->findAdminByIdQuery->execute($id), SetPasswordData::fromArray($request->validated()));

        return response()->json(['message' => __('Password set successfully.')]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->deleteAdminAction->execute($this->findAdminByIdQuery->execute($id), $request->user());

        return response()->json(['message' => __('Admin deleted successfully.')]);
    }
}
