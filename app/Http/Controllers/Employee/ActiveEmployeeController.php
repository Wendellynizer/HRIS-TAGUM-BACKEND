<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\ActiveEmployee;

class ActiveEmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = ActiveEmployee::all();

        return $data;
    }

    /**
     * Display the specified resource.
     */
    public function show(ActiveEmployee $activeEmployee)
    {
        return $activeEmployee;
    }

    public function list()
    {
        $activeEmployees = ActiveEmployee::all();

        return response()->json($activeEmployees->map(function ($employee) {
            return [
                'control_no' => $employee->ControlNo,
                'surname' => $employee->Surname,
                'firstname' => $employee->Firstname,
                'middlename' => $employee->Middlename,
                'fullname' => $employee->Name3,
                'name1' => $employee->Name1,
                'name2' => $employee->Name2,
                'name3' => $employee->Name3,
                'name4' => $employee->Name4,
                'Name1' => $employee->Name1,
                'Name2' => $employee->Name2,
                'Name3' => $employee->Name3,
                'Name4' => $employee->Name4,
                'designation' => $employee->Designation,
            ];
        }));
    }
}
