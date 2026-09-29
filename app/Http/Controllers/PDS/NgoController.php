<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Models\NGO;
use App\Models\PersonalInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NgoController extends Controller
{
    private array $fieldMap = [
        'org_name' => 'OrgName',
        'date_from' => 'DateFrom',
        'date_to' => 'DateTo',
        'no_hours' => 'NoHours',
        'org_position' => 'OrgPosition',
    ];

    /**
     * ngo.store
     */
    public function store(PersonalInfo $employee, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'org_name' => 'nullable|string|max:255',
            'date_from' => 'nullable|string|max:255',
            'date_to' => 'nullable|string|max:255',
            'no_hours' => 'nullable|string|max:255',
            'org_position' => 'nullable|string|max:255',
        ]);

        $attributes = ['CONTROLNO' => $employee->ControlNo];
        foreach ($this->fieldMap as $requestKey => $dbCol) {
            if (array_key_exists($requestKey, $validated)) {
                $attributes[$dbCol] = $validated[$requestKey];
            }
        }

        $newNgo = NGO::create($attributes);

        return response()->json([
            'success' => true,
            'message' => 'Voluntary work record created successfully.',
            'data' => [
                'id' => $newNgo->ID,
                'org_name' => $newNgo->OrgName,
                'date_from' => $newNgo->DateFrom,
                'date_to' => $newNgo->DateTo,
                'no_hours' => $newNgo->NoHours,
                'org_position' => $newNgo->OrgPosition,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * ngo.update
     */
    public function update(NGO $ngo, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'org_name' => 'sometimes|nullable|string|max:255',
            'date_from' => 'sometimes|nullable|string|max:255',
            'date_to' => 'sometimes|nullable|string|max:255',
            'no_hours' => 'sometimes|nullable|string|max:255',
            'org_position' => 'sometimes|nullable|string|max:255',
        ]);

        $attributes = collect($validated)
            ->filter(fn ($value, $key) => array_key_exists($key, $this->fieldMap))
            ->mapWithKeys(fn ($value, $key) => [$this->fieldMap[$key] => $value])
            ->all();

        if (! empty($attributes)) {
            $ngo->update($attributes);
        }

        return response()->json([
            'success' => true,
            'message' => 'Voluntary work record updated successfully.',
            'data' => [
                'id' => $ngo->ID,
                'org_name' => $ngo->OrgName,
                'date_from' => $ngo->DateFrom,
                'date_to' => $ngo->DateTo,
                'no_hours' => $ngo->NoHours,
                'org_position' => $ngo->OrgPosition,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * ngo.destroy
     */
    public function destroy(NGO $ngo): JsonResponse
    {
        $ngo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Voluntary work record deleted successfully.',
        ], Response::HTTP_OK);
    }
}
