<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\PersonalInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OrganizationController extends Controller
{
    private array $fieldMap = [
        'org_name' => 'Organization',
    ];

    /**
     * organization.store
     */
    public function store(PersonalInfo $employee, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'org_name' => 'required|string|max:255',
        ]);

        $attributes = ['ControlNo' => $employee->ControlNo];
        foreach ($this->fieldMap as $requestKey => $dbCol) {
            if (array_key_exists($requestKey, $validated)) {
                $attributes[$dbCol] = $validated[$requestKey];
            }
        }

        $newRecord = Organization::create($attributes);

        return response()->json([
            'success' => true,
            'message' => 'Organization record created successfully.',
            'data' => [
                'id' => $newRecord->ID,
                'org_name' => $newRecord->Organization,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * organization.update
     */
    public function update(Organization $organization, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'org_name' => 'sometimes|required|string|max:255',
        ]);

        $attributes = collect($validated)
            ->filter(fn ($value, $key) => array_key_exists($key, $this->fieldMap))
            ->mapWithKeys(fn ($value, $key) => [$this->fieldMap[$key] => $value])
            ->all();

        if (! empty($attributes)) {
            $organization->update($attributes);
        }

        return response()->json([
            'success' => true,
            'message' => 'Organization record updated successfully.',
            'data' => [
                'id' => $organization->ID,
                'org_name' => $organization->Organization,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * organization.destroy
     */
    public function destroy(Organization $organization): JsonResponse
    {
        $organization->delete();

        return response()->json([
            'success' => true,
            'message' => 'Organization record deleted successfully.',
        ], Response::HTTP_OK);
    }
}
