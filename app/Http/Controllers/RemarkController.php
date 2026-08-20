<?php

namespace App\Http\Controllers;

use App\Http\Requests\Employee\StoreRemarkRequest;
use App\Http\Requests\Employee\UpdateRemarkRequest;
use App\Http\Resources\RemarkResource;
use App\Models\PersonalInfo;
use App\Models\Remark;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class RemarkController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Remark::query();

        $controlNo = $request->query('control_no') ?? $request->query('controlno') ?? $request->query('Controlno');

        if (! empty($controlNo)) {
            $query->where('Controlno', $controlNo);
        }

        return RemarkResource::collection($query->latest('ID')->get());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PersonalInfo $employeeProfile, StoreRemarkRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $remark = $employeeProfile->remarks()->create([
            'Remarks' => $validated['remark'],
            'Rdate' => now()->toDateString(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Remark created successfully.',
            'data' => RemarkResource::make($remark),
        ], Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(Remark $remark): RemarkResource
    {
        return RemarkResource::make($remark);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRemarkRequest $request, Remark $remark): JsonResponse
    {
        $validated = $request->validated();
        $payload = [];

        if (isset($validated['remark'])) {
            $payload['Remarks'] = $validated['remark'];
        }

        if (array_key_exists('rdate', $validated)) {
            $payload['Rdate'] = $validated['rdate'];
        }

        $remark->update($payload);

        return response()->json([
            'success' => true,
            'message' => 'Remark updated successfully.',
            'data' => RemarkResource::make($remark),
        ], Response::HTTP_OK);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Remark $remark): JsonResponse
    {
        $remark->delete();

        return response()->json([
            'success' => true,
            'message' => 'Remark deleted successfully.',
            'data' => null,
        ], Response::HTTP_OK);
    }
}
