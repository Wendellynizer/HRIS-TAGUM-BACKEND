<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Models\EmployeeCivilService;
use App\Models\PersonalInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CivilServiceController extends Controller
{
    private array $fieldMap = [
        'code' => 'Codes',
        'service' => 'CivilServe',
        'dates' => 'Dates',
        'rates' => 'Rates',
        'place' => 'Place',
        'license_no' => 'LNumber',
        'license_date' => 'LDate',
    ];

    /**
     * civil_service.store
     */
    public function store(PersonalInfo $employee, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:100',
            'service' => 'required|string|max:255',
            'dates' => 'required|date',
            'rates' => 'nullable|numeric|decimal:0,2|max:100',
            'place' => 'required|string|max:255',
            'license_no' => 'nullable|string|max:100',
            'license_date' => 'nullable|date',
        ]);

        $attributes = ['ControlNo' => $employee->ControlNo];
        foreach ($this->fieldMap as $requestKey => $dbCol) {
            if (array_key_exists($requestKey, $validated)) {
                $attributes[$dbCol] = $validated[$requestKey];
            }
        }

        $newCivilService = EmployeeCivilService::create($attributes);

        return response()->json([
            'success' => true,
            'message' => 'Civil service record created successfully.',
            'data' => [
                'id' => $newCivilService->PMID,
                'code' => $newCivilService->Codes,
                'service' => $newCivilService->CivilServe,
                'dates' => $newCivilService->Dates,
                'rates' => $newCivilService->Rates,
                'place' => $newCivilService->Place,
                'license_no' => $newCivilService->LNumber,
                'license_date' => $newCivilService->LDate,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * civil_service.update
     */
    public function update(EmployeeCivilService $civilService, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'sometimes|required|string|max:100',
            'service' => 'sometimes|required|string|max:255',
            'dates' => 'sometimes|required|date',
            'rates' => 'sometimes|nullable|numeric|decimal:0,2|max:100',
            'place' => 'sometimes|required|string|max:255',
            'license_no' => 'sometimes|nullable|string|max:100',
            'license_date' => 'sometimes|nullable|date',
        ]);

        $attributes = collect($validated)
            ->filter(fn ($value, $key) => array_key_exists($key, $this->fieldMap))
            ->mapWithKeys(fn ($value, $key) => [$this->fieldMap[$key] => $value])
            ->all();

        if (! empty($attributes)) {
            $civilService->update($attributes);
        }

        return response()->json([
            'success' => true,
            'message' => 'Civil service record updated successfully.',
            'data' => [
                'id' => $civilService->PMID,
                'code' => $civilService->Codes,
                'service' => $civilService->CivilServe,
                'dates' => $civilService->Dates,
                'rates' => $civilService->Rates,
                'place' => $civilService->Place,
                'license_no' => $civilService->LNumber,
                'license_date' => $civilService->LDate,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * civil_service.destroy
     */
    public function destroy(EmployeeCivilService $civilService): JsonResponse
    {
        $civilService->delete();

        return response()->json([
            'success' => true,
            'message' => 'Civil service record deleted successfully.',
        ], Response::HTTP_OK);
    }
}
