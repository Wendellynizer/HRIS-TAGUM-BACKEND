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
                Constants::RECORDS_PER_PAGE,
                ['ControlNo as control_no', 'Surname as surname', 'Firstname as firstname', 'Middlename as middlename']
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
                'middlename' => $employeeProfile->Middlename,
            ],
            'services' => ServiceResource::collection($services),
        ]);
    }
}
