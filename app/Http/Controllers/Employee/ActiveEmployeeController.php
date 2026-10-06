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
                'designation' => $employee->Designation,
            ];
        }));
    }
}
