<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\Salaries\StoreSalaryRequest;
use App\Http\Requests\Libraries\Salaries\UpdateSalaryRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\Lookups\SalaryResource;
use App\Models\Salary;
use Illuminate\Http\JsonResponse;

class SalaryController extends Controller
{
    /**
     * salaries.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $salaries = Salary::query()
            ->applySearch([
                'Grade',
                'Step',
                'Rate',
            ])
            ->applySort(
                allowedColumns: [
                    'grade' => 'Grade',
                    'step' => 'Step',
                    'rate' => 'Rate',
                ],
                sortColumnString: $request->validated('sort'),
                defaultSort: [
                    'Step' => 'asc',
                ]
            )
            ->smartPaginate()
            ->through(fn(Salary $item) => SalaryResource::make($item));

        return response()->json($salaries);
    }

    /**
     * salaries.store
     */
    public function store(StoreSalaryRequest $request)
    {
        $validated = $request->validated();

        $salary = Salary::create([
            'Grade' => trim($validated['grade']),
            'Step' => (int) $validated['step'],
            'Rate' => (float) $validated['rate'],
        ]);

        return new SalaryResource($salary);
    }

    /**
     * salaries.show
     */
    public function show(Salary $salary)
    {
        return new SalaryResource($salary);
    }

    /**
     * salaries.update
     */
    public function update(UpdateSalaryRequest $request, Salary $salary)
    {
        $validated = $request->validated();

        $salary->update([
            'Grade' => trim($validated['grade']),
            'Step' => (int) $validated['step'],
            'Rate' => (float) $validated['rate'],
        ]);

        return new SalaryResource($salary);
    }

    /**
     * salaries.destroy
     */
    public function destroy(Salary $salary)
    {
        $salary->delete();

        return response()->noContent();
    }
}
