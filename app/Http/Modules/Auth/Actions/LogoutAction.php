<?php

namespace App\Http\Modules\Auth\Actions;

use App\GuardEnum;
use App\Models\Admin;
use App\Models\User;

class LogoutAction
{
    /**
     * Blacklist the token of the current session only; other devices stay signed in.
     */
    public function execute(Admin|User $account): void
    {
        auth(GuardEnum::of($account)->value)->logout();

        activity()->causedBy($account)->performedOn($account)->event('logged_out')->log("{$account->getMorphClass()}.logged_out");
    }
}
