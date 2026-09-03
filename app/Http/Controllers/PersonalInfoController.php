<?php

namespace App\Http\Controllers;

use App\Constants\Constants;
use App\Http\Requests\PersonalInfo\StorePersonalInfoRequest;
use App\Http\Requests\PersonalInfo\UpdatePersonalInfoRequest;
use App\Http\Resources\PersonalInfoResource;
use App\Models\PersonalInfo;
use App\Services\PersonalInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PersonalInfoController extends Controller
{
    // public function index(Request $request): JsonResponse
    // {

    //     $search = $request->input('search', '');
    //     // $page = $request->input('page', 1);
    //     $perPage = $request->input('per_page', Constants::RECORDS_PER_PAGE);
    //     // $sortBy = $request->input('sortBy', 'ControlNo');
    //     // $descending = $request->input('descending', false);

    //     $personalInfo = PersonalInfo::query()
    //         ->select([
    //             'PMID as id',
    //             'ControlNo as control_no',
    //             'Surname as surname',
    //             'Firstname as firstname',
    //             'Middlename as middlename',
    //         ])
    //         ->paginate($perPage);

    //     return response()->json($personalInfo);
    // }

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
            'personalInfoAdditional',
            'pwd',
            'children',
            'educations',
            'civilServices',
            'workExperiences',
            'ngos',
            'nonAcademics',
            'organizations',
            'trainings',
            'skills',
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

    /**
     * @response array{success: bool, message: string, data: null, errors: null}
     */
    public function destroy(
        PersonalInfo $personalInfo,
        PersonalInfoService $service,
    ): JsonResponse {

        $service->delete($personalInfo);

        return response()->json([
            'success' => true,
            'message' => 'Personal information deleted successfully.',
            'data' => null,
            'errors' => null,
        ], Response::HTTP_OK);
    }
}
