<?php

namespace App\Domain\Notifications\Queries;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;

class ListNotifications
{
    /**
     * The user's notifications, newest first.
     *
     * @return LengthAwarePaginator<int, DatabaseNotification>
     */
    public function handle(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return $user->notifications()->reorder()->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);
    }
}
