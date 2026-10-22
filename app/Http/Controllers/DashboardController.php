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

        $data = $this->dashboardService->getDashboardData($asOfDate !== null ? (string) $asOfDate : null);

        return response()->json([
            'success' => true,
            'data' => $data,
        ], Response::HTTP_OK);
    }
}
