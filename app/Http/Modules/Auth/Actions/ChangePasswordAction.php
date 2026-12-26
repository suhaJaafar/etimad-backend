<?php

namespace App\Http\Modules\Auth\Actions;

use App\GuardEnum;
use App\Http\Modules\Auth\DTOs\ChangePasswordData;
use App\Models\Admin;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tymon\JWTAuth\Exceptions\JWTException;

class ChangePasswordAction
{
    /**
     * Replace the password of a signed-in account and sign out its other devices: the tokens issued before the current
     * one are refused from now on, and the current session stays.
     */
    public function execute(Admin|User $account, ChangePasswordData $data): void
    {
        if (! Hash::check($data->currentPassword, $account->password)) {
            throw ValidationException::withMessages(['current_password' => __('The current password is incorrect.')]);
        }

        try {
            DB::beginTransaction();

            $account->update(['password' => Hash::make($data->password), 'tokens_invalidated_at' => $this->momentBeforeCurrentToken($account)]);

            activity()->causedBy($account)->performedOn($account)->event('password_changed')->log("{$account->getMorphClass()}.password_changed");

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    /**
     * One second before the current token was issued, so it alone survives; now, when there is no token (console).
     */
    private function momentBeforeCurrentToken(Admin|User $account): Carbon
    {
        try {
            $issuedAt = auth(GuardEnum::of($account)->value)->payload()->get('iat');
        } catch (JWTException) {
            $issuedAt = null;
        }

        return $issuedAt ? Carbon::createFromTimestamp((int) $issuedAt)->subSecond() : now();
    }
}
