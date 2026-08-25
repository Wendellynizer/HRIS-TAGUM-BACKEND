<?php

namespace App\Http\Controllers\Employee;

use App\Constants\Constants;
use App\Http\Controllers\Controller;
use App\Models\PersonalInfo;
use Illuminate\Http\Request;

class EmployeeProfileController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $employeeProfiles = PersonalInfo::query()
            ->paginate(
                Constants::RECORDS_PER_PAGE,
                [
                    'PMID',
                    'ControlNo',
                    'Surname',
                    'Firstname',
                    'Middlename',
                ]
            );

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
