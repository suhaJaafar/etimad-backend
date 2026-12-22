<?php

namespace App\Domain\Accounts\Actions;

use App\Models\Admin;
use App\Models\User;

class EndSessions
{
    /**
     * Sign an account out of every device by revoking all its tokens.
     */
    public function handle(Admin|User $account): void
    {
        $account->tokens()->delete();

        activity()->performedOn($account)->event('sessions_ended')->log("{$account->getMorphClass()}.sessions_ended");
    }
}
