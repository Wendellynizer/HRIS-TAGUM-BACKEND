<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Models\PersonalInfo;
use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SkillsController extends Controller
{
    private array $fieldMap = [
        'skill_name' => 'Skills',
    ];

    /**
     * skills.store
     */
    public function store(PersonalInfo $employee, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'skill_name' => 'required|string|max:255',
        ]);

        $attributes = ['ControlNo' => $employee->ControlNo];
        foreach ($this->fieldMap as $requestKey => $dbCol) {
            if (array_key_exists($requestKey, $validated)) {
                $attributes[$dbCol] = $validated[$requestKey];
            }
        }

        $newRecord = Skill::create($attributes);

        return response()->json([
            'success' => true,
            'message' => 'Skill record created successfully.',
            'data' => [
                'id' => $newRecord->ID,
                'skill_name' => $newRecord->Skills,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * skills.update
     */
    public function update(Skill $skill, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'skill_name' => 'sometimes|required|string|max:255',
        ]);

        $attributes = collect($validated)
            ->filter(fn ($value, $key) => array_key_exists($key, $this->fieldMap))
            ->mapWithKeys(fn ($value, $key) => [$this->fieldMap[$key] => $value])
            ->all();

        if (! empty($attributes)) {
            $skill->update($attributes);
        }

        return response()->json([
            'success' => true,
            'message' => 'Skill record updated successfully.',
            'data' => [
                'id' => $skill->ID,
                'skill_name' => $skill->Skills,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * skills.destroy
     */
    public function destroy(Skill $skill): JsonResponse
    {
        $skill->delete();

        return response()->json([
            'success' => true,
            'message' => 'Skill record deleted successfully.',
        ], Response::HTTP_OK);
    }
}
