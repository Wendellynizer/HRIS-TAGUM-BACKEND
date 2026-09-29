<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
// use App\Http\Requests\PersonalInfo\UpdateChildrenRequest;
use App\Models\Children;
use App\Models\PersonalInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// use Illuminate\Support\Facades\DB;

// use Illuminate\Support\Facades\Request;

class ChildrenController extends Controller
{
    /**
     * children.store
     */
    public function store(PersonalInfo $employee, Request $request)
    {
        $validated = $request->validate(
            [
                'child_name' => 'required|string|max:255',
                'birthdate' => 'required|date',
            ]
        );

        $newChild = Children::create([
            'ChildName' => $validated['child_name'],
            'BirthDate' => $validated['birthdate'],
            'ControlNo' => $employee->ControlNo,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Child record created successfully.',
            'data' => [
                'id' => $newChild->PMID,
                'child_name' => $newChild->ChildName,
                'birthdate' => $newChild->BirthDate,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * children.update
     */
    public function update(Children $child, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'child_name' => 'sometimes|required|string|max:255',
            'birthdate' => 'sometimes|required|date',
        ]);

        $attributes = [];

        if (array_key_exists('child_name', $validated)) {
            $attributes['ChildName'] = $validated['child_name'];
        }

        if (array_key_exists('birthdate', $validated)) {
            $attributes['BirthDate'] = $validated['birthdate'];
        }

        if (! empty($attributes)) {
            $child->update($attributes);
        }

        return response()->json([
            'success' => true,
            'message' => 'Child record updated successfully.',
            'data' => [
                'id' => $child->PMID,
                'child_name' => $child->ChildName,
                'birthdate' => $child->BirthDate,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * children.zdestroy
     */
    public function destroy(Children $child)
    {
        $child->delete();

        return response()->json([
            'success' => true,
            'message' => 'Child record deleted successfully.',
        ], Response::HTTP_OK);
    }
}
