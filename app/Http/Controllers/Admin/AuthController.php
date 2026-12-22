<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\Actions\ChangePassword;
use App\Domain\Auth\Actions\Login;
use App\Domain\Auth\Actions\Logout;
use App\Domain\Auth\Actions\ResetPassword;
use App\Domain\Auth\Actions\SendPasswordResetLink;
use App\Enums\Guard;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Resources\AccessTokenResource;
use App\Http\Resources\AdminResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin sign-in by email and password. Admins are created by the platform, never by signing up.
 */
class AuthController extends Controller
{
    private const Guard GUARD = Guard::Admin;

    public function login(LoginRequest $request, Login $login): JsonResponse
    {
        [$token, $admin] = $login->handle(self::GUARD, $request->validated('email'), $request->validated('password'), $request->validated('device_name'));

        return $this->success(new AccessTokenResource($token, $admin), __('Logged in successfully.'));
    }

    public function logout(Request $request, Logout $logout): JsonResponse
    {
        $logout->handle($request->user());

        return $this->success(message: __('Logged out successfully.'));
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success(new AdminResource($request->user()->load('roles')));
    }

    public function changePassword(ChangePasswordRequest $request, ChangePassword $changePassword): JsonResponse
    {
        $changePassword->handle($request->user(), $request->validated('current_password'), $request->validated('password'));

        return $this->success(message: __('Password changed successfully.'));
    }

    public function forgotPassword(ForgotPasswordRequest $request, SendPasswordResetLink $sendResetLink): JsonResponse
    {
        $sendResetLink->handle(self::GUARD, $request->validated('email'));

        return $this->success(message: __('A password reset link was sent to your email.'));
    }

    public function resetPassword(ResetPasswordRequest $request, ResetPassword $resetPassword): JsonResponse
    {
        $resetPassword->handle(self::GUARD, $request->validated());

        return $this->success(message: __('Password reset successfully.'));
    }
}
