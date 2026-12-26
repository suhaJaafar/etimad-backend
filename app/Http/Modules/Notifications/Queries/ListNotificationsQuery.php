<?php

namespace App\Http\Modules\Notifications\Queries;

use App\Http\Modules\Notifications\DTOs\NotificationListData;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;

class ListNotificationsQuery
{
    /**
     * The user's notifications, newest first.
     *
     * @return LengthAwarePaginator<int, DatabaseNotification>
     */
    public function execute(User $user, NotificationListData $filters): LengthAwarePaginator
    {
        return $user->notifications()->reorder()->orderByDesc('created_at')->orderByDesc('id')->paginate($filters->perPage);
    }
}
