<?php

namespace App\Http\Controllers\Admin;

use App\GuardEnum;
use App\Http\Controllers\Controller;
use App\Http\Modules\Auth\Actions\ChangePasswordAction;
use App\Http\Modules\Auth\Actions\LoginAction;
use App\Http\Modules\Auth\Actions\LogoutAction;
use App\Http\Modules\Auth\Actions\ResetPasswordAction;
use App\Http\Modules\Auth\Actions\SendPasswordResetLinkAction;
use App\Http\Modules\Auth\DTOs\ChangePasswordData;
use App\Http\Modules\Auth\DTOs\ForgotPasswordData;
use App\Http\Modules\Auth\DTOs\LoginData;
use App\Http\Modules\Auth\DTOs\ResetPasswordData;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Resources\AccessTokenResource;
use App\Http\Resources\AdminResource;
use Illuminate\Http\Request;

/**
 * Admin sign-in by email and password (JWT). Admins are created by the platform, never by signing up.
 */
class AuthController extends Controller
{
    private const GuardEnum GUARD = GuardEnum::Admin;

    public function __construct(
        private readonly LoginAction $loginAction,
        private readonly LogoutAction $logoutAction,
        private readonly ChangePasswordAction $changePasswordAction,
        private readonly SendPasswordResetLinkAction $sendPasswordResetLinkAction,
        private readonly ResetPasswordAction $resetPasswordAction,
    ) {}

    public function login(LoginRequest $request)
    {
        [$token, $admin] = $this->loginAction->execute(LoginData::fromArray($request->validated(), self::GUARD));

        return response()->json(['message' => __('Logged in successfully.'), 'data' => new AccessTokenResource($token, $admin)]);
    }

    public function logout(Request $request)
    {
        $this->logoutAction->execute($request->user());

        return response()->json(['message' => __('Logged out successfully.')]);
    }

    public function me(Request $request)
    {
        return response()->json(new AdminResource($request->user()->load('roles')));
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        $this->changePasswordAction->execute($request->user(), ChangePasswordData::fromArray($request->validated()));

        return response()->json(['message' => __('Password changed successfully.')]);
    }

    public function forgotPassword(ForgotPasswordRequest $request)
    {
        $this->sendPasswordResetLinkAction->execute(ForgotPasswordData::fromArray($request->validated(), self::GUARD));

        return response()->json(['message' => __('A password reset link was sent to your email.')]);
    }

    public function resetPassword(ResetPasswordRequest $request)
    {
        $this->resetPasswordAction->execute(ResetPasswordData::fromArray($request->validated(), self::GUARD));

        return response()->json(['message' => __('Password reset successfully.')]);
    }
}
