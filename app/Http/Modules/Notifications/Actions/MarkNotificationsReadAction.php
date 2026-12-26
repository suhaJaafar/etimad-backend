<?php

namespace App\Http\Modules\Notifications\Actions;

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class MarkNotificationsReadAction
{
    /**
     * Mark one notification read, or all of them when no id is given. Returns how many changed.
     */
    public function execute(User $user, ?string $id = null): int
    {
        if ($id === null) {
            return $user->unreadNotifications()->update(['read_at' => now()]);
        }

        $notification = $user->notifications()->find($id);

        if (! $notification) {
            throw new NotFoundHttpException(__('Notification not found.'));
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();

            return 1;
        }

        return 0;
    }
}
