<?php

namespace App\Http\Controllers\User;

use App\GuardEnum;
use App\Http\Controllers\Controller;
use App\Http\Modules\Auth\Actions\ChangePasswordAction;
use App\Http\Modules\Auth\Actions\LoginAction;
use App\Http\Modules\Auth\Actions\LogoutAction;
use App\Http\Modules\Auth\Actions\RegisterAction;
use App\Http\Modules\Auth\Actions\ResetPasswordAction;
use App\Http\Modules\Auth\Actions\SendPasswordResetLinkAction;
use App\Http\Modules\Auth\Actions\UpdateProfileAction;
use App\Http\Modules\Auth\DTOs\ChangePasswordData;
use App\Http\Modules\Auth\DTOs\ForgotPasswordData;
use App\Http\Modules\Auth\DTOs\LoginData;
use App\Http\Modules\Auth\DTOs\RegisterData;
use App\Http\Modules\Auth\DTOs\ResetPasswordData;
use App\Http\Modules\Auth\DTOs\UpdateProfileData;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\AccessTokenResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applicant sign-up and sign-in by email and password (JWT).
 */
class AuthController extends Controller
{
    private const GuardEnum GUARD = GuardEnum::User;

    public function __construct(
        private readonly RegisterAction $registerAction,
        private readonly LoginAction $loginAction,
        private readonly LogoutAction $logoutAction,
        private readonly UpdateProfileAction $updateProfileAction,
        private readonly ChangePasswordAction $changePasswordAction,
        private readonly SendPasswordResetLinkAction $sendPasswordResetLinkAction,
        private readonly ResetPasswordAction $resetPasswordAction,
    ) {}

    public function register(RegisterRequest $request)
    {
        [$token, $user] = $this->registerAction->execute(RegisterData::fromArray($request->validated()));

        return response()->json(['message' => __('Registered successfully.'), 'data' => new AccessTokenResource($token, $user)], Response::HTTP_CREATED);
    }

    public function login(LoginRequest $request)
    {
        [$token, $user] = $this->loginAction->execute(LoginData::fromArray($request->validated(), self::GUARD));

        return response()->json(['message' => __('Logged in successfully.'), 'data' => new AccessTokenResource($token, $user)]);
    }

    public function logout(Request $request)
    {
        $this->logoutAction->execute($request->user());

        return response()->json(['message' => __('Logged out successfully.')]);
    }

    public function me(Request $request)
    {
        return response()->json(new UserResource($request->user()));
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $this->updateProfileAction->execute($request->user(), UpdateProfileData::fromArray($request->validated()));

        return response()->json(['message' => __('Profile updated successfully.'), 'data' => new UserResource($user)]);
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
