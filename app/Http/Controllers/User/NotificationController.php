<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Modules\Notifications\Actions\MarkNotificationsReadAction;
use App\Http\Modules\Notifications\DTOs\NotificationListData;
use App\Http\Modules\Notifications\Queries\ListNotificationsQuery;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\Request;

/**
 * The applicant's in-app notifications: a rejected or expired document, a newly required one, a complete application.
 */
class NotificationController extends Controller
{
    public function __construct(
        private readonly ListNotificationsQuery $listNotificationsQuery,
        private readonly MarkNotificationsReadAction $markNotificationsReadAction,
    ) {}

    public function index(Request $request)
    {
        $notifications = $this->listNotificationsQuery->execute($request->user(), NotificationListData::fromArray($request->query()));

        return NotificationResource::collection($notifications)
            ->additional(['meta' => ['unread_count' => $request->user()->unreadNotifications()->count()]]);
    }

    public function unreadCount(Request $request)
    {
        return response()->json(['unread_count' => $request->user()->unreadNotifications()->count()]);
    }

    public function read(Request $request, string $id)
    {
        $this->markNotificationsReadAction->execute($request->user(), $id);

        return response()->json(['message' => __('Marked as read.')]);
    }

    public function readAll(Request $request)
    {
        $count = $this->markNotificationsReadAction->execute($request->user());

        return response()->json(['message' => __('All notifications marked as read.'), 'marked' => $count]);
    }
}
