<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Models\EmployeeEducation;
use App\Models\PersonalInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EducationController extends Controller
{
    private array $fieldMap = [
        'education' => 'Education',
        'school' => 'School',
        'code' => 'Codes',
        'degree' => 'Degree',
        'num_units' => 'NumUnits',
        'year_level' => 'YearLevel',
        'date_attended' => 'DateAttend',
        'honors' => 'Honors',
        'graduated' => 'Graduated',
        'orders' => 'Orders',
    ];

    /**
     * education.store
     */
    public function store(PersonalInfo $employee, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'education' => 'required|string|max:255',
            'school' => 'required|string|max:255',
            'code' => 'required|string|max:100',
            'degree' => 'required|string|max:255',
            'num_units' => 'nullable|numeric',
            'year_level' => 'nullable|string|max:100',
            'date_attended' => 'required|string|max:100',
            'honors' => 'nullable|string|max:255',
            'graduated' => 'required|string|max:50|in:YES,NO',
            'orders' => 'nullable|integer',
        ]);

        $attributes = ['ControlNo' => $employee->ControlNo];
        foreach ($this->fieldMap as $requestKey => $dbCol) {
            if (array_key_exists($requestKey, $validated)) {
                $attributes[$dbCol] = $validated[$requestKey];
            }
        }

        $newEducation = EmployeeEducation::create($attributes);

        return response()->json([
            'success' => true,
            'message' => 'Education record created successfully.',
            'data' => [
                'id' => $newEducation->PMID,
                'education' => $newEducation->Education,
                'school' => $newEducation->School,
                'code' => $newEducation->Codes,
                'degree' => $newEducation->Degree,
                'num_units' => $newEducation->NumUnits,
                'year_level' => $newEducation->YearLevel,
                'date_attended' => $newEducation->DateAttend,
                'honors' => $newEducation->Honors,
                'graduated' => $newEducation->Graduated,
                'orders' => $newEducation->Orders,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * education.update
     */
    public function update(EmployeeEducation $education, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'education' => 'sometimes|required|string|max:255',
            'school' => 'sometimes|required|string|max:255',
            'code' => 'sometimes|required|string|max:100',
            'degree' => 'sometimes|required|string|max:255',
            'num_units' => 'sometimes|nullable|numeric',
            'year_level' => 'sometimes|nullable|string|max:100',
            'date_attended' => 'sometimes|required|string|max:100',
            'honors' => 'sometimes|nullable|string|max:255',
            'graduated' => 'sometimes|required|string|max:50|in:YES,NO',
            'orders' => 'sometimes|nullable|integer',
        ]);

        $attributes = collect($validated)
            ->filter(fn ($value, $key) => array_key_exists($key, $this->fieldMap))
            ->mapWithKeys(fn ($value, $key) => [$this->fieldMap[$key] => $value])
            ->all();

        if (! empty($attributes)) {
            $education->update($attributes);
        }

        return response()->json([
            'success' => true,
            'message' => 'Education record updated successfully.',
            'data' => [
                'id' => $education->PMID,
                'education' => $education->Education,
                'school' => $education->School,
                'code' => $education->Codes,
                'degree' => $education->Degree,
                'num_units' => $education->NumUnits,
                'year_level' => $education->YearLevel,
                'date_attended' => $education->DateAttend,
                'honors' => $education->Honors,
                'graduated' => $education->Graduated,
                'orders' => $education->Orders,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * education.destroy
     */
    public function destroy(EmployeeEducation $education): JsonResponse
    {
        $education->delete();

        return response()->json([
            'success' => true,
            'message' => 'Education record deleted successfully.',
        ], Response::HTTP_OK);
    }
}
