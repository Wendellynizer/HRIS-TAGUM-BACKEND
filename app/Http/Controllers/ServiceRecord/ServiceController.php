<?php

/**
 * Handles invdividual service record 
 */

namespace App\Http\Controllers\ServiceRecord;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRecord\StoreServiceRequest;
use App\Http\Requests\ServiceRecord\UpdateServiceRequest;
use App\Http\Resources\ServiceRecord\ServiceResource;
use App\Models\PersonalInfo;
use App\Models\Service;
use Illuminate\Http\Response;

class ServiceController extends Controller
{
    /**
     * Store a newly created resource in storage.
     */
    public function store(PersonalInfo $employeeProfile, StoreServiceRequest $request)
    {
        $service = $employeeProfile->services()->create($request->validatedMappedData());

        return response()->json([
            'success' => true,
            'message' => 'Service record added successfully.',
            'data' => ServiceResource::make($service),
        ], Response::HTTP_CREATED);
    }

    public function show(Service $service)
    {
        return ServiceResource::make($service);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateServiceRequest $request, Service $service)
    {
        $service->update($request->validatedMappedData());

        return response()->json([
            'success' => true,
            'message' => 'Service record updated successfully.',
            'data' => ServiceResource::make($service),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Service $service)
    {
        $service->delete();

        return response()->json([
            'success' => true,
            'message' => 'Service record deleted successfully.',
        ]);
    }
}
