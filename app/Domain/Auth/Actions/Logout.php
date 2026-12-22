<?php

namespace App\Domain\Auth\Actions;

use App\Models\Admin;
use App\Models\User;

class Logout
{
    /**
     * Revoke the token of the current session only; other devices stay signed in.
     */
    public function handle(Admin|User $account): void
    {
        $account->currentAccessToken()->delete();

        activity()->causedBy($account)->performedOn($account)->event('logged_out')->log("{$account->getMorphClass()}.logged_out");
    }
}
