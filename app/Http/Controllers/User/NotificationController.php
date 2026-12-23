<?php

namespace App\Http\Controllers\User;

use App\Domain\Notifications\Actions\MarkNotificationsRead;
use App\Domain\Notifications\Queries\ListNotifications;
use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The applicant's in-app notifications: a rejected or expired document, a newly required one, a complete application.
 */
class NotificationController extends Controller
{
    public function index(Request $request, ListNotifications $listNotifications): JsonResponse
    {
        return $this->success(NotificationResource::collection($listNotifications->handle($request->user(), min(max($request->integer('per_page', 20), 1), 100)))
            ->additional(['meta' => ['unread_count' => $request->user()->unreadNotifications()->count()]]));
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return $this->success(['unread_count' => $request->user()->unreadNotifications()->count()]);
    }

    public function read(Request $request, string $id, MarkNotificationsRead $markRead): JsonResponse
    {
        $markRead->handle($request->user(), $id);

        return $this->success(message: __('Marked as read.'));
    }

    public function readAll(Request $request, MarkNotificationsRead $markRead): JsonResponse
    {
        $count = $markRead->handle($request->user());

        return $this->success(['marked' => $count], __('All notifications marked as read.'));
    }
}
