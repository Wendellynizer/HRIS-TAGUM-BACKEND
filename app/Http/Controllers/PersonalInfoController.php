<?php

namespace App\Http\Controllers;

use App\Http\Requests\PDS\StorePdsPersonalUpdateRequest;
use App\Http\Requests\PersonalInfo\StorePersonalInfoRequest;
use App\Http\Requests\PersonalInfo\UpdatePersonalInfoRequest;
use App\Http\Resources\PersonalInfoResource;
use App\Models\PersonalInfo;
use App\Services\PersonalInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PersonalInfoController extends Controller
{
    public function index()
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

    // ! NOT WORKING YET
    public function update(
        UpdatePersonalInfoRequest $request,
        PersonalInfo $personalInfo,
        PersonalInfoService $service
    ): JsonResponse {
        $result = $service->requestUpdate(
            $personalInfo,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Personal Data Sheet update request has been sent.',
            'data' => $result,
            'errors' => null,
        ], Response::HTTP_OK);
    }

    public function requestUpdate(StorePdsPersonalUpdateRequest $request, PersonalInfoService $service, PersonalInfo $personalInfo)
    {

        $result = $service->requestUpdate(
            $personalInfo,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Personal Data Sheet update request has been sent.',
            'data' => $result,
            'errors' => null,
        ], Response::HTTP_OK);
    }

    public function destroy(PersonalInfo $personalInfo)
    {
        //
    }
}
