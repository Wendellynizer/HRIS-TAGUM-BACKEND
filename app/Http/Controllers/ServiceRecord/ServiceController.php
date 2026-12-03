<?php

namespace App\Http\Controllers\ServiceRecord;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRecord\StoreServiceRequest;
use App\Http\Requests\ServiceRecord\UpdateServiceRequest;
use App\Http\Resources\ServiceRecord\ServiceResource;
use App\Models\PersonalInfo;
use App\Models\Service;
use App\Services\ServiceRecordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ServiceController extends Controller
{
    /**
     * service.list
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->input('perPage', Constants::RECORDS_PER_PAGE)));

        $sortBy = $request->input('sortBy', 'Surname');
        $sortColumn = match (strtolower((string) $sortBy)) {
            'control_no', 'controlno' => 'ControlNo',
            'firstname' => 'Firstname',
            default => 'Surname',
        };

        $sortDirection = strtolower((string) $request->input('sortDirection', 'asc'));
        $sortDirection = in_array($sortDirection, ['asc', 'desc'], true) ? $sortDirection : 'asc';

        $employees = PersonalInfo::query()
            ->select([
                'PMID as id',
                'ControlNo',
                'ControlNo as control_no',
                'Surname as surname',
                'Firstname as firstname',
                'MIddlename as middlename',
                'Pics as profile_picture',
            ])
            ->with(['latestService' => function ($query) {
                $query->select([
                    'xService.ControlNo',
                    'xService.Office as office',
                    'xService.Designation as designation',
                    'xService.Divisions as division',
                ]);
            }])
            ->filter($request->only(['search', 'control_no', 'surname', 'firstname']))
            ->orderBy($sortColumn, $sortDirection)
            ->paginate($perPage)
            ->through(function ($item) {
                $item->profile_picture = $item->profile_picture
                    ? Storage::disk('public')->url($item->profile_picture)
                    : null;

                $latest = $item->latestService;
                $item->office = $latest?->office;
                $item->designation = $latest?->designation;
                $item->division = $latest?->division;

                unset($item->latestService, $item->ControlNo);

                return $item;
            });

        return response()->json($employees);
    }

    /**
     * employee services
     */
    public function showEmployeeServices(PersonalInfo $employee): JsonResponse
    {

        $services = $employee->services()
            ->orderByDesc('FromDate')
            ->get();

        return response()->json([
            'employee' => [
                'pmid' => $employee->PMID,
                'control_no' => $employee->ControlNo,
                'surname' => $employee->Surname,
                'firstname' => $employee->Firstname,
                'middlename' => $employee->MIddlename,
                'maidenname' => $employee->MaidenName,
                'birthdate' => $employee->BirthDate?->format('Y-m-d'),
                'birth_place' => $employee->BirthPlace,
            ],
            'services' => ServiceResource::collection($services),
        ]);
    }

    /**
     * service.create
     */
    public function store(
        PersonalInfo $employee,
        ServiceRecordService $serviceRecordService,
        StoreServiceRequest $request
    ): JsonResponse {
        $service = $serviceRecordService->createServiceRecord($employee->ControlNo, $request->validatedMappedData());

        return response()->json([
            'success' => true,
            'message' => 'Service record added successfully.',
            'data' => ServiceResource::make($service),
        ], Response::HTTP_CREATED);
    }

    /**
     * service.show
     */
    public function show(Service $service): ServiceResource
    {
        return ServiceResource::make($service);
    }

    /**
     * service.update
     */
    public function update(
        Service $service,
        ServiceRecordService $serviceRecordService,
        UpdateServiceRequest $request
    ): JsonResponse {
        $service = $serviceRecordService->updateServiceRecord($service, $request->validatedMappedData());

        return response()->json([
            'success' => true,
            'message' => 'Service record updated successfully.',
            'data' => ServiceResource::make($service),
        ]);
    }

    /**
     * service.destroy
     */
    public function destroy(Service $service, ServiceRecordService $serviceRecordService): JsonResponse
    {
        $serviceRecordService->deleteServiceRecord($service);

        return response()->json([
            'success' => true,
            'message' => 'Service record deleted successfully.',
        ]);
    }
}
