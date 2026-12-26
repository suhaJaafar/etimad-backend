<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;

/**
 * Runs after auth: a deactivated account, or a token issued before the account was signed out of every device, is
 * refused with a 401, since a JWT stays valid by itself until it expires.
 */
class EnsureAccountCanUseToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();

        if (($account instanceof Admin || $account instanceof User) && ($account->is_active !== null && ! $account->is_active || $this->wasIssuedBeforeInvalidation($account))) {
            throw new AuthenticationException;
        }

        return $next($request);
    }

    private function wasIssuedBeforeInvalidation(Admin|User $account): bool
    {
        if ($account->tokens_invalidated_at === null) {
            return false;
        }

        try {
            $issuedAt = auth()->payload()->get('iat');
        } catch (JWTException) {
            return false;
        }

        return $issuedAt !== null && (int) $issuedAt <= Carbon::parse($account->tokens_invalidated_at)->getTimestamp();
    }
}
