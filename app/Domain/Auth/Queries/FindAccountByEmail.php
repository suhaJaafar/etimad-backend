<?php

namespace App\Domain\Auth\Queries;

use App\Enums\Guard;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class FindAccountByEmail
{
    /**
     * The active account registered with this email in the guard's table, or a 422 / 403 response.
     */
    public function handle(Guard $guard, string $email): Admin|User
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
