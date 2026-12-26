<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Modules\Accounts\Actions\EndSessionsAction;
use App\Http\Modules\Accounts\Actions\SetPasswordAction;
use App\Http\Modules\Accounts\DTOs\SetPasswordData;
use App\Http\Modules\Users\Actions\ActivateUserAction;
use App\Http\Modules\Users\Actions\CreateUserAction;
use App\Http\Modules\Users\Actions\DeactivateUserAction;
use App\Http\Modules\Users\Actions\DeleteUserAction;
use App\Http\Modules\Users\Actions\UpdateUserAction;
use App\Http\Modules\Users\DTOs\CreateUserData;
use App\Http\Modules\Users\DTOs\UpdateUserData;
use App\Http\Modules\Users\DTOs\UserListData;
use App\Http\Modules\Users\Queries\FindUserByIdQuery;
use App\Http\Modules\Users\Queries\ListUsersQuery;
use App\Http\Requests\IndexUserRequest;
use App\Http\Requests\SetPasswordRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * The applicant accounts, managed by the staff.
 */
class UserController extends Controller
{
    public function __construct(
        private readonly ListUsersQuery $listUsersQuery,
        private readonly FindUserByIdQuery $findUserByIdQuery,
        private readonly CreateUserAction $createUserAction,
        private readonly UpdateUserAction $updateUserAction,
        private readonly ActivateUserAction $activateUserAction,
        private readonly DeactivateUserAction $deactivateUserAction,
        private readonly EndSessionsAction $endSessionsAction,
        private readonly SetPasswordAction $setPasswordAction,
        private readonly DeleteUserAction $deleteUserAction,
    ) {
        $this->middleware('permission:users.view')->only(['index', 'show']);
        $this->middleware('permission:users.create')->only('store');
        $this->middleware('permission:users.edit')->only(['update', 'activate', 'deactivate', 'endSessions', 'setPassword']);
        $this->middleware('permission:users.delete')->only('destroy');
    }

    public function index(IndexUserRequest $request)
    {
        $users = $this->listUsersQuery->execute(UserListData::fromArray($request->validated()));

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request)
    {
        $user = $this->createUserAction->execute(CreateUserData::fromArray($request->validated()));

        return response()->json(['message' => __('User created successfully.'), 'data' => new UserResource($user)], Response::HTTP_CREATED);
    }

    public function show(int $id)
    {
        return response()->json(new UserResource($this->findUserByIdQuery->execute($id)));
    }

    public function update(UpdateUserRequest $request, int $id)
    {
        $user = $this->updateUserAction->execute($this->findUserByIdQuery->execute($id), UpdateUserData::fromArray($request->validated()));

        return response()->json(['message' => __('User updated successfully.'), 'data' => new UserResource($user)]);
    }

    public function activate(int $id)
    {
        $user = $this->activateUserAction->execute($this->findUserByIdQuery->execute($id));

        return response()->json(['message' => __('User activated successfully.'), 'data' => new UserResource($user)]);
    }

    public function deactivate(int $id)
    {
        $user = $this->deactivateUserAction->execute($this->findUserByIdQuery->execute($id));

        return response()->json(['message' => __('User deactivated successfully.'), 'data' => new UserResource($user)]);
    }

    public function endSessions(int $id)
    {
        $this->endSessionsAction->execute($this->findUserByIdQuery->execute($id));

        return response()->json(['message' => __('The user was signed out of every device.')]);
    }

    public function setPassword(SetPasswordRequest $request, int $id)
    {
        $this->setPasswordAction->execute($this->findUserByIdQuery->execute($id), SetPasswordData::fromArray($request->validated()));

        return response()->json(['message' => __('Password set successfully.')]);
    }

    public function destroy(int $id)
    {
        $this->deleteUserAction->execute($this->findUserByIdQuery->execute($id));

        return response()->json(['message' => __('User deleted successfully.')]);
    }
}
