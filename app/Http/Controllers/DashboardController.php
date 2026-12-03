<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DashboardController extends Controller
{
    public function __construct(
        public DashboardService $dashboardService
    ) {}

    /**
     * Display dashboard workforce statistics and monitoring content.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $asOfDate = $request->query('as_of_date') ?? $request->query('date');
        $perPage = $request->query('per_page');

        $data = $this->dashboardService->getDashboardData(
            $asOfDate !== null ? (string) $asOfDate : null,
            $perPage !== null ? max(1, min(100, (int) $perPage)) : null,
        );

        return response()->json([
            'success' => true,
            'data' => $data,
        ], Response::HTTP_OK);
    }
}
