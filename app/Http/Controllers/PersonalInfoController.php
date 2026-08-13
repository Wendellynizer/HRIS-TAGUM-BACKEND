<?php

namespace App\Http\Controllers;

use App\Http\Requests\PersonalInfo\StorePersonalInfoRequest;
use App\Http\Resources\PersonalInfoResource;
use App\Models\PersonalInfo;
use App\Services\PersonalInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PersonalInfoController extends Controller
{
    public function index()
    {
        $personalInfo = PersonalInfo::query()
            ->paginate(10,
                [
                    'ControlNo',
                    'Surname',
                    'FirstName',
                    'MiddleName',
                ]
            );

        return response()->json($personalInfo);
    }

    public function store(
        StorePersonalInfoRequest $request,
        PersonalInfoService $service
    ): JsonResponse {
        $personalInfo = $service->create(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Personal information created successfully.',
            'data' => PersonalInfoResource::make($personalInfo),
            'errors' => null,
        ], Response::HTTP_CREATED);
    }


    public function show(PersonalInfo $personalInfo)
    {
        $data = $personalInfo->load([
            'personalInfoAddition',
            'children',
            'educations',
            'civilServices',
            'workExperiences',
            'ngos',
            'nonAcademics',
            'organizations',
            'trainings',
            'skills',
            'personalDiversity',
            'references',
        ]);

        return PersonalInfoResource::make($data);
    }

  
    public function update(Request $request, PersonalInfo $personalInfo)
    {
        //
    }

    public function destroy(PersonalInfo $personalInfo)
    {
        //
    }
}
