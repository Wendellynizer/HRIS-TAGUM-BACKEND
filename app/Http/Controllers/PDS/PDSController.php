<?php

namespace App\Http\Controllers\PDS;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Http\Requests\PersonalInfo\StorePersonalInfoRequest;
use App\Http\Requests\PersonalInfo\UpdatePersonalInfoRequest;
use App\Http\Resources\PersonalInfoResource;
use App\Models\PersonalInfo;
use App\Services\PersonalInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PDSController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('perPage', Constants::RECORDS_PER_PAGE);

        $sortBy = $request->input('sortBy', 'Surname');
        $sortColumn = match (strtolower((string) $sortBy)) {
            'control_no', 'controlno' => 'ControlNo',
            'firstname' => 'Firstname',
            default => 'Surname',
        };

        $sortDirection = strtolower((string) $request->input('sortDirection', 'asc'));
        $sortDirection = in_array($sortDirection, ['asc', 'desc'], true) ? $sortDirection : 'asc';

        $personalInfo = PersonalInfo::query()
            ->select([
                'PMID as id',
                'ControlNo as control_no',
                'Surname as surname',
                'Firstname as firstname',
                'Middlename as middlename',
                'Pics as profile_picture',
            ])
            ->filter($request->only(['search', 'control_no', 'surname', 'firstname']))
            ->orderBy($sortColumn, $sortDirection)
            ->paginate($perPage)
            ->through(function ($item) {
                // ! wont work in prod db
                $item->profile_picture = $item->profile_picture
                    ? Storage::disk('public')->url($item->profile_picture)
                    : null;

                return $item;
            });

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
