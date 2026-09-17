<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\SalarySchedules\StoreSalaryScheduleRequest;
use App\Http\Requests\Libraries\SalarySchedules\UpdateSalaryScheduleRequest;
use App\Http\Requests\PaginationRequest;
use App\Models\SalarySchedule;
use Illuminate\Http\JsonResponse;

class SalaryScheduleController extends Controller
{
    /**
     * salary-schedules.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $status = $request->input('employee_status');

        $query = SalarySchedule::query()
            ->select('Status', 'Grade')
            ->distinct();

        if ($status) {
            $query->where('Status', $status);
        }

        $paginated = $query
            ->apiSort($request, [
                'status' => 'Status',
                'grade' => 'Grade',
                'salary_grade' => 'Grade',
            ], 'Grade')
            ->apiPaginate($request)
            ->through(function ($item) {
                $steps = SalarySchedule::where('Status', $item->Status)
                    ->where('Grade', $item->Grade)
                    ->get();

                $formatted = [
                    'status' => $item->Status,
                    'salary_grade' => $item->Grade,
                ];

                for ($i = 1; $i <= 8; $i++) {
                    $formatted['step'.$i] = 0.00;
                }

                foreach ($steps as $step) {
                    if (isset($step->Steps) && $step->Steps >= 1 && $step->Steps <= 8) {
                        $formatted['step'.$step->Steps] = (float) $step->Salary;
                    }
                }

                return $formatted;
            });

        return response()->json($paginated);
    }

    /**
     * salary-schedules.show
     */
    public function show(string $employeeStatus, string $grade): JsonResponse
    {
        $steps = SalarySchedule::where('Status', $employeeStatus)
            ->where('Grade', $grade)
            ->get();

        if ($steps->isEmpty()) {
            return response()->json(['message' => 'Salary schedule not found'], 404);
        }

        $formatted = [
            'status' => $employeeStatus,
            'salary_grade' => $grade,
        ];

        for ($i = 1; $i <= 8; $i++) {
            $formatted['step'.$i] = 0.00;
        }

        foreach ($steps as $step) {
            if (isset($step->Steps) && $step->Steps >= 1 && $step->Steps <= 8) {
                $formatted['step'.$step->Steps] = (float) $step->Salary;
            }
        }

        return response()->json($formatted);
    }

    /**
     * salary-schedules.store
     */
    public function store(StoreSalaryScheduleRequest $request)
    {
        $validated = $request->validated();
        $status = $validated['employee_status'];
        $grade = $validated['salary_grade'];

        // Prevent duplicates by cleaning up old records for this exact Grade/Status.
        SalarySchedule::where('Status', $status)->where('Grade', $grade)->delete();

        $created = [];
        for ($i = 1; $i <= 8; $i++) {
            $salary = $validated['step'.$i] ?? 0.00;

            $created[] = SalarySchedule::create([
                'Status' => $status,
                'Grade' => $grade,
                'Steps' => $i,
                'Salary' => $salary,
            ]);
        }

        return response()->json(['message' => 'Salary schedule created', 'count' => count($created)], 201);
    }

    /**
     * salary-schedules.update
     */
    public function update(UpdateSalaryScheduleRequest $request, string $employeeStatus, string $grade)
    {
        $exists = SalarySchedule::where('Status', $employeeStatus)
            ->where('Grade', $grade)
            ->exists();

        if (! $exists) {
            return response()->json(['message' => 'Salary schedule not found'], 404);
        }

        $validated = $request->validated();

        if (isset($validated['salary_grade'])) {
            SalarySchedule::where('Status', $employeeStatus)
                ->where('Grade', $grade)
                ->update(['Grade' => $validated['salary_grade']]);

            // Update the local $grade variable so subsequent step updates apply to the new grade name
            $grade = $validated['salary_grade'];
        }

        foreach (range(1, 8) as $step) {
            $key = 'step'.$step;

            if (array_key_exists($key, $validated)) {
                $salary = $validated[$key] ?? 0.00;

                SalarySchedule::updateOrCreate(
                    ['Status' => $employeeStatus, 'Grade' => $grade, 'Steps' => $step],
                    ['Salary' => $salary]
                );
            }
        }

        return response()->json(['message' => 'Salary schedule updated successfully']);
    }

    /**
     * salary-schedules.destroy
     */
    public function destroy(string $status, string $grade)
    {
        $deleted = SalarySchedule::where('Status', $status)
            ->where('Grade', $grade)
            ->delete();

        return response()->json(['message' => 'Salary schedule deleted', 'deleted_count' => $deleted]);
    }
}
