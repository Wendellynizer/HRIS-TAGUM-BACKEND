<?php

namespace App\Http\Controllers\Employee;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Models\PersonalInfo;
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
        $perPage = $request->input('perPage', Constants::RECORDS_PER_PAGE);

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

        return response()->json($employeeProfiles);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // ! no for now
    }

    /**
     * Display the specified resource.
     */
    public function show(PersonalInfo $employeeProfile)
    {
        $employeeProfile->load([
            'personalInfoAdditional:ID,ControlNo,FatherFirstname,FatherMiddlename,MotherFirstname,MotherMiddlename',
            'educations:PMID,ControlNo,Education,School,Degree,Graduated',
            'civilServices:PMID,ControlNo,CivilServe',
            'trainings:PMID,ControlNo,Training,Dates,DateFrom,DateTo',
            'services:PMID,ControlNo,FromDate,ToDate,Designation,Status,Office,RateDay,RateMon,SepData',
            'remarks',
        ]);

        $employeeProfile->setVisible([
            'PMID',
            'ControlNo',
            'Pics',
            'Firstname',
            'Middlename',
            'Surname',
            'Sex',
            'CivilStatus',
            'BloodType',
            'BirthDate',
            'BirthPlace',
            'Address',
            'FatherName',
            'MotherName',
            'personalInfoAdditional',
            'educations',
            'civilServices',
            'trainings',
            'services',
            'remarks',
        ]);

        return response()->json($employeeProfile);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        // ! no for now
    }
}
