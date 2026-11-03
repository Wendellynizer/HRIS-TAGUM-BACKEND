<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaginationRequest;
use App\Models\ActiveEmployee;
use Illuminate\Http\JsonResponse;

class StepIncrementNoticeController extends Controller
{
    public function index(PaginationRequest $request): JsonResponse
    {
        $employees = ActiveEmployee::query()
            ->select('ControlNo', 'Name1', 'Designation')
            ->apiPaginate($request);

        return response()->json($employees);
    }
}


