<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Accounts\Actions\EndSessions;
use App\Domain\Accounts\Actions\SetPassword;
use App\Domain\Users\Actions\ActivateUser;
use App\Domain\Users\Actions\CreateUser;
use App\Domain\Users\Actions\DeactivateUser;
use App\Domain\Users\Actions\DeleteUser;
use App\Domain\Users\Actions\UpdateUser;
use App\Domain\Users\Queries\FindUser;
use App\Domain\Users\Queries\ListUsers;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexUserRequest;
use App\Http\Requests\SetPasswordRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

/**
 * The applicant accounts, managed by the staff.
 */
class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:users.view')->only(['index', 'show']);
        $this->middleware('permission:users.create')->only('store');
        $this->middleware('permission:users.edit')->only(['update', 'activate', 'deactivate', 'endSessions', 'setPassword']);
        $this->middleware('permission:users.delete')->only('destroy');
    }

    public function index(IndexUserRequest $request, ListUsers $listUsers): JsonResponse
    {
        return $this->success(UserResource::collection($listUsers->handle($request->validated())));
    }

    public function store(StoreUserRequest $request, CreateUser $createUser): JsonResponse
    {
        $user = $createUser->handle($request->safe()->only(['name', 'email', 'phone', 'password']));

        return $this->success(new UserResource($user), __('User created successfully.'), 201);
    }

    public function show(string $id, FindUser $findUser): JsonResponse
    {
        return $this->success(new UserResource($findUser->handle($id)));
    }

    public function update(UpdateUserRequest $request, string $id, FindUser $findUser, UpdateUser $updateUser): JsonResponse
    {
        $user = $updateUser->handle($findUser->handle($id), $request->safe()->only(['name', 'email', 'phone']));

        return $this->success(new UserResource($user), __('User updated successfully.'));
    }

    public function activate(string $id, FindUser $findUser, ActivateUser $activateUser): JsonResponse
    {
        return $this->success(new UserResource($activateUser->handle($findUser->handle($id))), __('User activated successfully.'));
    }

    public function deactivate(string $id, FindUser $findUser, DeactivateUser $deactivateUser): JsonResponse
    {
        return $this->success(new UserResource($deactivateUser->handle($findUser->handle($id))), __('User deactivated successfully.'));
    }

    public function endSessions(string $id, FindUser $findUser, EndSessions $endSessions): JsonResponse
    {
        $endSessions->handle($findUser->handle($id));

        return $this->success(message: __('The user was signed out of every device.'));
    }

    public function setPassword(SetPasswordRequest $request, string $id, FindUser $findUser, SetPassword $setPassword): JsonResponse
    {
        $setPassword->handle($findUser->handle($id), $request->validated('password'));

        return $this->success(message: __('Password set successfully.'));
    }

    public function destroy(string $id, FindUser $findUser, DeleteUser $deleteUser): JsonResponse
    {
        $deleteUser->handle($findUser->handle($id));

        return $this->success(message: __('User deleted successfully.'));
    }
}
