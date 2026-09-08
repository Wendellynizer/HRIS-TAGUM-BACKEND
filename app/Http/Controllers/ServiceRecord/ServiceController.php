<?php

/**
 * Handles individual service records.
 */

namespace App\Http\Controllers\ServiceRecord;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRecord\StoreServiceRequest;
use App\Http\Requests\ServiceRecord\UpdateServiceRequest;
use App\Http\Resources\ServiceRecord\ServiceResource;
use App\Models\PersonalInfo;
use App\Models\Service;
use App\Services\ServiceRecordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ServiceController extends Controller
{
    /**
     * service-record.create
     */
    public function store(
        PersonalInfo $employeeProfile,
        ServiceRecordService $serviceRecordService,
        StoreServiceRequest $request
    ): JsonResponse {
        $service = $serviceRecordService->createServiceRecord($employeeProfile->ControlNo, $request->validatedMappedData());

        return response()->json([
            'success' => true,
            'message' => 'Service record added successfully.',
            'data' => ServiceResource::make($service),
        ], Response::HTTP_CREATED);
    }

    public function show(Service $service): ServiceResource
    {
        return ServiceResource::make($service);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        Service $service,
        ServiceRecordService $serviceRecordService,
        UpdateServiceRequest $request
    ): JsonResponse {
        $service = $serviceRecordService->updateServiceRecord($service, $request->validatedMappedData());

        return response()->json([
            'success' => true,
            'message' => 'Service record updated successfully.',
            'data' => ServiceResource::make($service),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Service $service, ServiceRecordService $serviceRecordService): JsonResponse
    {
        $serviceRecordService->deleteServiceRecord($service);

        return response()->json([
            'success' => true,
            'message' => 'Service record deleted successfully.',
        ]);
    }
}
