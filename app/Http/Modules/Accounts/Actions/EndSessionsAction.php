<?php

namespace App\Http\Modules\Accounts\Actions;

use App\Models\Admin;
use App\Models\User;

class EndSessionsAction
{
    /**
     * Sign an account out of every device: the tokens issued up to now are refused from now on.
     */
    public function execute(Admin|User $account): void
    {
        $account->update(['tokens_invalidated_at' => now()]);

        activity()->performedOn($account)->event('sessions_ended')->log("{$account->getMorphClass()}.sessions_ended");
    }
}
