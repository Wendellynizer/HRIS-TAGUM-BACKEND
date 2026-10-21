<?php

namespace App\Http\Controllers;

use App\Constants\Constants;
use App\Models\HrisNotification;
use App\Models\HrisUser;
use App\Services\PdsNotificationSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    /**
     * Display a listing of the user's notifications.
     */
    public function index(Request $request, PdsNotificationSyncService $syncService): JsonResponse
    {
        /** @var HrisUser $user */
        $user = $request->user();

        $syncService->syncOpportunistically($user);

        $unreadCount = $user->unreadNotifications()->count();

        $notifications = $user->notifications()
            ->when($request->query('filter') === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when($request->query('filter') === 'read', fn ($query) => $query->whereNotNull('read_at'))
            ->paginate($request->integer('per_page', Constants::RECORDS_PER_PAGE));

        return response()->json([
            'success' => true,
            'data' => $notifications->items(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
                'unread_count' => $unreadCount,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        /** @var HrisUser $user */
        $user = $request->user();

        /** @var HrisNotification|null $notification */
        $notification = $user->notifications()->where('id', $id)->first();

        if (! $notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
            'data' => $notification->fresh(),
        ], Response::HTTP_OK);
    }

    /**
     * Mark all notifications as read for current user.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        /** @var HrisUser $user */
        $user = $request->user();

        $user->unreadNotifications()->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read.',
        ], Response::HTTP_OK);
    }

    /**
     * Remove a specific notification.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        /** @var HrisUser $user */
        $user = $request->user();

        /** @var HrisNotification|null $notification */
        $notification = $user->notifications()->where('id', $id)->first();

        if (! $notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted.',
        ], Response::HTTP_OK);
    }
}
