<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Models\NonAcademic;
use App\Models\PersonalInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NonAcademicController extends Controller
{
    private array $fieldMap = [
        'non_academic_name' => 'NonAcademic',
    ];

    /**
     * non_academic.store
     */
    public function store(PersonalInfo $employee, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'non_academic_name' => 'required|string|max:255',
        ]);

        $attributes = ['ControlNo' => $employee->ControlNo];
        foreach ($this->fieldMap as $requestKey => $dbCol) {
            if (array_key_exists($requestKey, $validated)) {
                $attributes[$dbCol] = $validated[$requestKey];
            }
        }

        $newRecord = NonAcademic::create($attributes);

        return response()->json([
            'success' => true,
            'message' => 'Non-academic record created successfully.',
            'data' => [
                'id' => $newRecord->ID,
                'non_academic_name' => $newRecord->NonAcademic,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * non_academic.update
     */
    public function update(NonAcademic $nonAcademic, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'non_academic_name' => 'sometimes|required|string|max:255',
        ]);

        $attributes = collect($validated)
            ->filter(fn ($value, $key) => array_key_exists($key, $this->fieldMap))
            ->mapWithKeys(fn ($value, $key) => [$this->fieldMap[$key] => $value])
            ->all();

        if (! empty($attributes)) {
            $nonAcademic->update($attributes);
        }

        return response()->json([
            'success' => true,
            'message' => 'Non-academic record updated successfully.',
            'data' => [
                'id' => $nonAcademic->ID,
                'non_academic_name' => $nonAcademic->NonAcademic,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * non_academic.destroy
     */
    public function destroy(NonAcademic $nonAcademic): JsonResponse
    {
        $nonAcademic->delete();

        return response()->json([
            'success' => true,
            'message' => 'Non-academic record deleted successfully.',
        ], Response::HTTP_OK);
    }
}
