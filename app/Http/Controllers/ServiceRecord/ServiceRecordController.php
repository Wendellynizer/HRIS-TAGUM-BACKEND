<?php

namespace App\Http\Controllers\ServiceRecord;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceRecord\ServiceResource;
use App\Models\PersonalInfo;

class ServiceRecordController extends Controller
{
    public function index()
    {
        $employees = PersonalInfo::query()
            ->paginate(
                Constants::PAGINATION_PER_PAGE,
                ['ControlNo', 'Surname', 'Firstname', 'Middlename']
            );

        return response()->json($employees);
    }

    public function show(PersonalInfo $employeeProfile)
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
                'Middlename' => $employeeProfile->Middlename,
            ],
            'services' => ServiceResource::collection($services),
        ]);
    }
}
