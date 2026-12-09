<?php

namespace App\Http\Controllers\Employee;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeProfile\EmployeeProfileResource;
use App\Models\PersonalInfo;
use App\Services\EmployeeProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmployeeProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, $request->integer(
            'perPage',
            $request->integer('per_page', Constants::RECORDS_PER_PAGE)
        )));

        $sortBy = $request->input('sortBy', 'Surname');
        $sortColumn = match (strtolower((string) $sortBy)) {
            'control_no', 'controlno' => 'ControlNo',
            'firstname' => 'Firstname',
            default => 'Surname',
        };

        $sortDirection = strtolower((string) $request->input('sortDirection', 'asc'));
        $sortDirection = in_array($sortDirection, ['asc', 'desc'], true) ? $sortDirection : 'asc';

        $employeeProfiles = PersonalInfo::query()
            ->select([
                'PMID',
                'ControlNo',
                'Surname',
                'Firstname',
                'MIddlename',
                'Pics',
            ])
            ->with(['latestService' => function ($query) {
                $query->select([
                    'xService.ControlNo', // Required for relationship mapping
                    'xService.PMID as id',
                    'xService.Designation as designation',
                    'xService.Office as office',
                    'xService.Status as status',
                    'xService.FromDate as from_date',
                    'xService.ToDate as to_date',
                ]);
            }])
            ->filter($request->only(['search', 'control_no', 'surname', 'firstname']))
            ->when($request->boolean('is_active'), function ($query) {
                $today = now()->toDateString();

                $query->whereHas('services', fn($q) => $q
                    ->whereColumn('FromDate', '<>', 'ToDate')
                    ->where('FromDate', '<=', $today)
                    ->where('ToDate', '>=', $today));
            })
            ->when($request->input('status'), function ($query, $status) {
                $query->whereHas('latestService', function ($q) use ($status) {
                    $q->where('Status', $status);
                });
            })
            ->when($request->input('office'), function ($query, $office) {
                $query->whereHas('latestService', function ($q) use ($office) {
                    $q->where('Office', $office);
                });
            })
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('PMID', $sortDirection)
            ->cursorPaginate($perPage);

        $payload = $employeeProfiles->toArray();
        $payload['data'] = $employeeProfiles->getCollection()->map(fn(PersonalInfo $item) => [
            'id' => $item->PMID,
            'ControlNo' => $item->ControlNo,
            'control_no' => $item->ControlNo,
            'surname' => $item->Surname,
            'firstname' => $item->Firstname,
            'middlename' => $item->MIddlename,
            'profile_picture' => $item->Pics
                ? Storage::disk('public')->url($item->Pics)
                : null,
            'services' => $item->latestService,
        ])->values();

        return response()->json($payload);
    }

    /**
     * Display the specified resource.
     */
    public function show(PersonalInfo $employeeProfile, EmployeeProfileService $service): JsonResponse
    {

        $employeeDetails = $service->getEmployeeProfileDetails($employeeProfile);

        $employeeDetails->service_record_summary = $service->getServiceRecordSummary($employeeDetails->services);
        $employeeDetails->government_record_summary = $service->getGovernmentRecordSummary($employeeDetails->services);

        return response()->json(EmployeeProfileResource::make($employeeDetails));
    }
}
