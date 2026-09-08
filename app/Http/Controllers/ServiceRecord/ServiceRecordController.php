<?php

/**
 * Handles employee who holds service records
 */

namespace App\Http\Controllers\ServiceRecord;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceRecord\ServiceResource;
use App\Models\PersonalInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// ! CONTROLLER NOT USED
class ServiceRecordController extends Controller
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
                $item->profile_picture = $item->profile_picture
                    ? Storage::disk('public')->url($item->profile_picture)
                    : null;

                return $item;
            });

        return response()->json($employees);
    }

    /**
     * shows all services of a specific employee
     */
    public function show(PersonalInfo $employeeProfile): JsonResponse
    {

        $services = $employeeProfile->services()
            ->orderByDesc('FromDate')
            ->get();

        return response()->json([
            'employee' => [
                'pmid' => $employeeProfile->PMID,
                'control_no' => $employeeProfile->ControlNo,
                'surname' => $employeeProfile->Surname,
                'firstname' => $employeeProfile->Firstname,
                'middlename' => $employeeProfile->Middlename,
                'birthdate' => $employeeProfile->BirthDate?->format('Y-m-d'),
                'birth_place' => $employeeProfile->BirthPlace,
            ],
            'services' => ServiceResource::collection($services),
        ]);
    }
}
