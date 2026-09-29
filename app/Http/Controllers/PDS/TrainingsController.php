<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Models\PersonalInfo;
use App\Models\Training;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TrainingsController extends Controller
{
    private array $fieldMap = [
        'training_name' => 'Training',
        'dates' => 'Dates',
        'num_hours' => 'NumHours',
        'conductor' => 'Conductor',
        'date_from' => 'DateFrom',
        'date_to' => 'DateTo',
        'type' => 'type',
    ];

    /**
     * training.store
     */
    public function store(PersonalInfo $employee, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'training_name' => 'nullable|string|max:255',
            'dates' => 'nullable|string|max:255',
            'num_hours' => 'nullable|string|max:255',
            'conductor' => 'nullable|string|max:255',
            'date_from' => 'nullable|string|max:255',
            'date_to' => 'nullable|string|max:255',
            'type' => 'nullable|string|max:255',
        ]);

        $attributes = ['ControlNo' => $employee->ControlNo];
        foreach ($this->fieldMap as $requestKey => $dbCol) {
            if (array_key_exists($requestKey, $validated)) {
                $attributes[$dbCol] = $validated[$requestKey];
            }
        }

        $newTraining = Training::create($attributes);

        return response()->json([
            'success' => true,
            'message' => 'Training record created successfully.',
            'data' => [
                'id' => $newTraining->PMID,
                'training_name' => $newTraining->Training,
                'dates' => $newTraining->Dates,
                'num_hours' => $newTraining->NumHours,
                'conductor' => $newTraining->Conductor,
                'date_from' => $newTraining->DateFrom,
                'date_to' => $newTraining->DateTo,
                'type' => $newTraining->type,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * training.update
     */
    public function update(Training $training, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'training_name' => 'sometimes|nullable|string|max:255',
            'dates' => 'sometimes|nullable|string|max:255',
            'num_hours' => 'sometimes|nullable|string|max:255',
            'conductor' => 'sometimes|nullable|string|max:255',
            'date_from' => 'sometimes|nullable|string|max:255',
            'date_to' => 'sometimes|nullable|string|max:255',
            'type' => 'sometimes|nullable|string|max:255',
        ]);

        $attributes = collect($validated)
            ->filter(fn ($value, $key) => array_key_exists($key, $this->fieldMap))
            ->mapWithKeys(fn ($value, $key) => [$this->fieldMap[$key] => $value])
            ->all();

        if (! empty($attributes)) {
            $training->update($attributes);
        }

        return response()->json([
            'success' => true,
            'message' => 'Training record updated successfully.',
            'data' => [
                'id' => $training->PMID,
                'training_name' => $training->Training,
                'dates' => $training->Dates,
                'num_hours' => $training->NumHours,
                'conductor' => $training->Conductor,
                'date_from' => $training->DateFrom,
                'date_to' => $training->DateTo,
                'type' => $training->type,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * training.destroy
     */
    public function destroy(Training $training): JsonResponse
    {
        $training->delete();

        return response()->json([
            'success' => true,
            'message' => 'Training record deleted successfully.',
        ], Response::HTTP_OK);
    }
}
