<?php

namespace App\Http\Controllers\PDS;

use App\Http\Controllers\Controller;
use App\Http\Requests\PDS\StorePDSRequest;
use App\Http\Requests\PDS\UpdatePDSRequest;
use App\Http\Resources\PDSResource;
use App\Models\PersonalInfo;
use App\Services\PDSService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PDSController extends Controller
{

    public function __construct(
        private readonly PDSService $service
    ) {}

    /**
     * Display a listing of the resource.
     */
    // public function index(Request $request): JsonResponse
    // {
    //     $perPage = $request->input('perPage', Constants::RECORDS_PER_PAGE);

    //     $sortBy = $request->input('sortBy', 'Surname');
    //     $sortColumn = match (strtolower((string) $sortBy)) {
    //         'control_no', 'controlno' => 'ControlNo',
    //         'firstname' => 'Firstname',
    //         default => 'Surname',
    //     };

    //     $sortDirection = strtolower((string) $request->input('sortDirection', 'asc'));
    //     $sortDirection = in_array($sortDirection, ['asc', 'desc'], true) ? $sortDirection : 'asc';

    //     $personalInfo = PersonalInfo::query()
    //         ->select([
    //             'PMID as id',
    //             'ControlNo',
    //             'ControlNo as control_no',
    //             'Surname as surname',
    //             'Firstname as firstname',
    //             'Middlename as middlename',
    //             'Pics as profile_picture',
    //         ])
    //         ->with(['latestService' => function ($query) {
    //             $query->select([
    //                 'xService.ControlNo', // Required for relationship mapping
    //                 'xService.PMID as id',
    //                 'xService.Designation as designation',
    //                 'xService.Office as office',
    //                 'xService.Status as status',
    //                 'xService.FromDate as from_date',
    //                 'xService.ToDate as to_date',
    //             ]);
    //         }])
    //         ->filter($request->only(['search', 'control_no', 'surname', 'firstname']))
    //         ->when($request->input('status'), function ($query, $status) {
    //             $query->whereHas('latestService', function ($q) use ($status) {
    //                 $q->where('Status', $status);
    //             });
    //         })
    //         ->when($request->input('office'), function ($query, $office) {
    //             $query->whereHas('latestService', function ($q) use ($office) {
    //                 $q->where('Office', $office);
    //             });
    //         })
    //         ->orderBy($sortColumn, $sortDirection)
    //         ->paginate($perPage)
    //         ->through(function ($item) {
    //             $item->profile_picture = $item->profile_picture
    //                 ? Storage::disk('public')->url($item->profile_picture)
    //                 : null;

    //             $item->setRelation('services', $item->latestService);
    //             unset($item->latestService);

    //             return $item;
    //         });

    //     return response()->json($personalInfo);
    // }

    public function store(
        StorePDSRequest $request,
    ): JsonResponse {

        $personalInfo = $this->service->createPDS(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Personal Data Sheet created successfully.',
            'data' => PDSResource::make($personalInfo),
            'errors' => null,
        ], Response::HTTP_CREATED);
    }

    public function show(PersonalInfo $personalInfo): PDSResource
    {
        $personalInfo->load([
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

        return PDSResource::make($personalInfo);
    }

    /**
     * @response array{success: bool, message: string, data: PDSResource, errors: null}
     */
    public function update(
        UpdatePDSRequest $request,
        PersonalInfo $personalInfo,
    ): JsonResponse {
        $personalInfo = $this->service->update(
            $personalInfo,
            $request->validated(),
        );

        return response()->json([
            'success' => true,
            'message' => 'Personal Data Sheet updated successfully.',
            'data' => new PDSResource($personalInfo),
            'errors' => null,
        ], Response::HTTP_OK);
    }

    /**
     * @response array{success: bool, message: string, data: null, errors: null}
     */
    public function destroy(
        PersonalInfo $personalInfo,
    ): JsonResponse {
        $this->service->delete($personalInfo);

        return response()->json([
            'success' => true,
            'message' => 'Personal information deleted successfully.',
            'data' => null,
            'errors' => null,
        ], Response::HTTP_OK);
    }
}
