<?php

namespace App\Http\Controllers;

use App\Constants\Constants;
use App\Models\HrisNotification;
use App\Models\HrisUser;
use App\Repositories\ServiceChangeRequestRepository;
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
            ->paginate($request->integer('per_page', Constants::RECORDS_PER_PAGE))
            ->through(function (HrisNotification $notification) {
                $payload = is_array($notification->data)
                    ? $notification->data
                    : (json_decode((string) $notification->data, true) ?: []);

                $type = $payload['type'] ?? null;
                $controlNo = $payload['control_no'] ?? null;

                $url = match (true) {
                    $type === 'pds_update' && ! empty($controlNo) => "/request-status/pds-requests/{$controlNo}",
                    default => '/request-status',
                };

                unset($payload['link']);
                $payload['url'] = $url;

                return [
                    'id' => $notification->id,
                    'data' => $payload,
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at,
                ];
            });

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
     * Fetch preview notifications along with pending request counts for bell dropdown.
     */
    public function preview(
        Request $request,
        PdsNotificationSyncService $syncService,
        ServiceChangeRequestRepository $serviceChangeRepo
    ): JsonResponse {
        /** @var HrisUser $user */
        $user = $request->user();

        $syncService->syncOpportunistically($user);

        $unreadCount = $user->unreadNotifications()->count();

        $notifications = $user->notifications()
            ->take(5)
            ->get()
            ->map(function (HrisNotification $notification) {
                $payload = is_array($notification->data)
                    ? $notification->data
                    : (json_decode((string) $notification->data, true) ?: []);

                $type = $payload['type'] ?? null;
                $controlNo = $payload['control_no'] ?? null;

                $url = match (true) {
                    $type === 'pds_update' && ! empty($controlNo) => "/request-status/pds-requests/{$controlNo}",
                    default => '/request-status',
                };

                unset($payload['link']);
                $payload['url'] = $url;

                return [
                    'id' => $notification->id,
                    'data' => $payload,
                    'read_at' => $notification->read_at,
                    'created_at' => $notification->created_at,
                ];
            });

        $pdsUpdatePendingCount = $syncService->getPendingCount();

        $serviceRecordChangePendingCount = $serviceChangeRepo->countPendingRequests();

        return response()->json([
            'success' => true,
            'data' => [
                'notifications' => $notifications,
                'unread_count' => $unreadCount,
                'pending_pds_update_count' => $pdsUpdatePendingCount,
                'pending_service_record_change_count' => $serviceRecordChangePendingCount,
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
