<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Models\PersonalInfo;
use App\Models\WorkExperience;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class WorkExperienceController extends Controller
{
    private array $fieldMap = [
        'date_from' => 'WFrom',
        'date_to' => 'WTo',
        'position' => 'WPosition',
        'company' => 'WCompany',
        'salary' => 'WSalary',
        'grade' => 'WGrade',
        'status' => 'Status',
        'is_government' => 'WGov',
    ];

    /**
     * work_experience.store
     */
    public function store(PersonalInfo $employee, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date_from' => 'required|date',
            'date_to' => 'required|date',
            'position' => 'required|string|max:200',
            'company' => 'required|string|max:200',
            'salary' => 'required|numeric|decimal:0,2',
            'grade' => 'nullable|string|max:50',
            'status' => 'required|string|max:50',
            'is_government' => ['required', 'string', 'max:5', Rule::in(['YES', 'NO'])],
        ]);

        $attributes = ['CONTROLNO' => $employee->ControlNo];
        foreach ($this->fieldMap as $requestKey => $dbCol) {
            if (array_key_exists($requestKey, $validated)) {
                $attributes[$dbCol] = $validated[$requestKey];
            }
        }

        $newWorkExperience = WorkExperience::create($attributes);

        return response()->json([
            'success' => true,
            'message' => 'Work experience record created successfully.',
            'data' => [
                'id' => $newWorkExperience->ID,
                'date_from' => $newWorkExperience->WFrom,
                'date_to' => $newWorkExperience->WTo,
                'position' => $newWorkExperience->WPosition,
                'company' => $newWorkExperience->WCompany,
                'salary' => $newWorkExperience->WSalary,
                'grade' => $newWorkExperience->WGrade,
                'status' => $newWorkExperience->Status,
                'is_government' => $newWorkExperience->WGov,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * work_experience.update
     */
    public function update(WorkExperience $workExperience, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date_from' => 'sometimes|required|date',
            'date_to' => 'sometimes|required|date',
            'position' => 'sometimes|required|string|max:200',
            'company' => 'sometimes|required|string|max:200',
            'salary' => 'sometimes|required|numeric|decimal:0,2',
            'grade' => 'sometimes|nullable|string|max:50',
            'status' => 'sometimes|required|string|max:50',
            'is_government' => ['sometimes', 'required', 'string', 'max:5', Rule::in(['YES', 'NO'])],
        ]);

        $attributes = collect($validated)
            ->filter(fn ($value, $key) => array_key_exists($key, $this->fieldMap))
            ->mapWithKeys(fn ($value, $key) => [$this->fieldMap[$key] => $value])
            ->all();

        if (! empty($attributes)) {
            $workExperience->update($attributes);
        }

        return response()->json([
            'success' => true,
            'message' => 'Work experience record updated successfully.',
            'data' => [
                'id' => $workExperience->ID,
                'date_from' => $workExperience->WFrom,
                'date_to' => $workExperience->WTo,
                'position' => $workExperience->WPosition,
                'company' => $workExperience->WCompany,
                'salary' => $workExperience->WSalary,
                'grade' => $workExperience->WGrade,
                'status' => $workExperience->Status,
                'is_government' => $workExperience->WGov,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * work_experience.destroy
     */
    public function destroy(WorkExperience $workExperience): JsonResponse
    {
        $workExperience->delete();

        return response()->json([
            'success' => true,
            'message' => 'Work experience record deleted successfully.',
        ], Response::HTTP_OK);
    }
}
