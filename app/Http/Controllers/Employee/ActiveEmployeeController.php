<?php

namespace App\Http\Controllers\Employee;

use App\Enums\PlantCodeType;
use App\Http\Controllers\Controller;
use App\Models\ActiveEmployee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

    public function list(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(PlantCodeType::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $validated['status'] ?? null;
        $search = trim((string) ($validated['search'] ?? ''));

        $activeEmployees = ActiveEmployee::query()
            ->select([
                'ControlNo',
                'Surname',
                'Firstname',
                'MIddlename',
                'Name1',
                'Name2',
                'Name3',
                'Name4',
                'Designation',
                'BirthDate',
            ])
            ->when($status, fn(Builder $query) => $query->where('Status', $status))
            ->when($search !== '', fn(Builder $query) => $query->where(fn(Builder $q) => $q
                ->where('ControlNo', 'like', "%{$search}%")
                ->orWhere('Name1', 'like', "%{$search}%")))
            ->orderBy('Surname')
            ->limit(10)
            ->get();

        return response()->json($activeEmployees->map(function ($employee) {
            $age = $employee->BirthDate?->age;

            return [
                'control_no' => $employee->ControlNo,
                'surname' => $employee->Surname,
                'firstname' => $employee->Firstname,
                'middlename' => $employee->MIddlename,
                'fullname' => $employee->Name3,
                'name1' => $employee->Name1,
                'name2' => $employee->Name2,
                'name3' => $employee->Name3,
                'name4' => $employee->Name4,
                'designation' => $employee->Designation,
                'age' => $age,
            ];
        }));
    }
}
