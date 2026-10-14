<?php

namespace App\Http\Controllers\Superadmin;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\Activity;
use App\Models\HrisUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /**
     * Display a listing of activity logs.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('perPage', Constants::RECORDS_PER_PAGE), 100));

        $query = Activity::query()
            ->with(['causer'])
            ->latest('id');

        if ($request->filled('log_name')) {
            $query->where('log_name', $request->string('log_name')->toString());
        }

        if ($request->filled('event')) {
            $query->where('event', $request->string('event')->toString());
        }

        if ($request->filled('causer_id')) {
            $query->where('causer_type', HrisUser::class)
                ->where('causer_id', (int) $request->input('causer_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where('description', 'like', "%{$search}%");
        }

        $logs = $query->paginate($perPage);

        return response()->json([
            'data' => ActivityLogResource::collection($logs->items()),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    /**
     * Display the specified activity log.
     */
    public function show(Activity $activity): JsonResponse
    {
        $activity->loadMissing(['causer']);

        return response()->json([
            'data' => new ActivityLogResource($activity),
        ]);
    }
}
