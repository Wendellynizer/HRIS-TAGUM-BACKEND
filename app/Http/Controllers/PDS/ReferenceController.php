<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Models\PersonalInfo;
use App\Models\Reference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReferenceController extends Controller
{
    private array $fieldMap = [
        'name' => 'Names',
        'address' => 'Address',
        'tel_no' => 'TelNo',
    ];

    /**
     * reference.store
     */
    public function store(PersonalInfo $employee, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'tel_no' => 'required|string|max:255',
        ]);

        $attributes = ['ControlNo' => $employee->ControlNo];
        foreach ($this->fieldMap as $requestKey => $dbCol) {
            if (array_key_exists($requestKey, $validated)) {
                $attributes[$dbCol] = $validated[$requestKey];
            }
        }

        $newRecord = Reference::create($attributes);

        return response()->json([
            'success' => true,
            'message' => 'Reference record created successfully.',
            'data' => [
                'id' => $newRecord->PMID,
                'name' => $newRecord->Names,
                'address' => $newRecord->Address,
                'tel_no' => $newRecord->TelNo,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * reference.update
     */
    public function update(Reference $reference, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'address' => 'sometimes|required|string|max:255',
            'tel_no' => 'sometimes|required|string|max:255',
        ]);

        $attributes = collect($validated)
            ->filter(fn ($value, $key) => array_key_exists($key, $this->fieldMap))
            ->mapWithKeys(fn ($value, $key) => [$this->fieldMap[$key] => $value])
            ->all();

        if (! empty($attributes)) {
            $reference->update($attributes);
        }

        return response()->json([
            'success' => true,
            'message' => 'Reference record updated successfully.',
            'data' => [
                'id' => $reference->PMID,
                'name' => $reference->Names,
                'address' => $reference->Address,
                'tel_no' => $reference->TelNo,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * reference.destroy
     */
    public function destroy(Reference $reference): JsonResponse
    {
        $reference->delete();

        return response()->json([
            'success' => true,
            'message' => 'Reference record deleted successfully.',
        ], Response::HTTP_OK);
    }
}
