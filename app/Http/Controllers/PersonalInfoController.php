<?php

namespace App\Http\Controllers;

use App\Http\Requests\PersonalInfo\StorePersonalInfoRequest;
use App\Http\Requests\PersonalInfo\UpdatePersonalInfoRequest;
use App\Http\Resources\PersonalInfoResource;
use App\Models\PersonalInfo;
use App\Services\PersonalInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PersonalInfoController extends Controller
{
    public function index(): JsonResponse
    {
        $personalInfo = PersonalInfo::query()
            ->paginate(
                10,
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
        PersonalInfoService $service,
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

    public function show(PersonalInfo $personalInfo): PersonalInfoResource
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

    /**
     * @response array{success: bool, message: string, data: PersonalInfoResource, errors: null}
     */
    public function update(
        UpdatePersonalInfoRequest $request,
        PersonalInfo $personalInfo,
        PersonalInfoService $service,
    ): JsonResponse {
        $personalInfo = $service->update(
            $personalInfo,
            $request->validated(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Personal information updated successfully.',
            'data' => new PersonalInfoResource($personalInfo),
            'errors' => null,
        ], Response::HTTP_OK);
    }

    public function destroy(PersonalInfo $personalInfo): void
    {
        //
    }
}
