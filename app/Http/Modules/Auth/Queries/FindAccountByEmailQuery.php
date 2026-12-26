<?php

namespace App\Http\Modules\Auth\Queries;

use App\GuardEnum;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class FindAccountByEmailQuery
{
    /**
     * The active account registered with this email in the guard's table, or a 422 / 403 response.
     */
    public function execute(GuardEnum $guard, string $email): Admin|User
    {
        $account = $guard->model()::query()->where('email', $email)->first();

        if (! $account) {
            throw ValidationException::withMessages(['email' => __('This email is not registered.')]);
        }

        if (! $account->is_active) {
            throw new AccessDeniedHttpException(__('This account is deactivated.'));
        }

        return $account;
    }
}
