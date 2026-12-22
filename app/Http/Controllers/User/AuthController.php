<?php

namespace App\Http\Controllers\User;

use App\Domain\Auth\Actions\ChangePassword;
use App\Domain\Auth\Actions\Login;
use App\Domain\Auth\Actions\Logout;
use App\Domain\Auth\Actions\Register;
use App\Domain\Auth\Actions\ResetPassword;
use App\Domain\Auth\Actions\SendPasswordResetLink;
use App\Domain\Auth\Actions\UpdateProfile;
use App\Enums\Guard;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\AccessTokenResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Applicant sign-up and sign-in by email and password.
 */
class AuthController extends Controller
{
    private const Guard GUARD = Guard::User;

    public function register(RegisterRequest $request, Register $register): JsonResponse
    {
        [$token, $user] = $register->handle($request->validated());

        return $this->success(new AccessTokenResource($token, $user), __('Registered successfully.'), 201);
    }

    public function login(LoginRequest $request, Login $login): JsonResponse
    {
        [$token, $user] = $login->handle(self::GUARD, $request->validated('email'), $request->validated('password'), $request->validated('device_name'));

        return $this->success(new AccessTokenResource($token, $user), __('Logged in successfully.'));
    }

    public function logout(Request $request, Logout $logout): JsonResponse
    {
        $logout->handle($request->user());

        return $this->success(message: __('Logged out successfully.'));
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success(new UserResource($request->user()));
    }

    public function updateProfile(UpdateProfileRequest $request, UpdateProfile $updateProfile): JsonResponse
    {
        $user = $updateProfile->handle($request->user(), $request->validated());

        return $this->success(new UserResource($user), __('Profile updated successfully.'));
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
