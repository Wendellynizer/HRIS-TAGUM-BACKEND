<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\Designations\StoreDesignationRequest;
use App\Http\Requests\Libraries\Designations\UpdateDesignationRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\Lookups\DesignationResource;
use App\Models\Designation;
use App\Models\Salary;
use App\Models\SalarySchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class DesignationController extends Controller
{
    /**
     * designations.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $designations = Designation::query()
            ->applySearch([
                'Codes',
                'Descriptions',
                'Status',
                'Grade'
            ], $request->validated('search'))
            ->applySort(
                allowedColumns: [
                    'code' => 'Codes',
                    'description' => 'Descriptions',
                    'status' => 'Status',
                    'grade' => 'Grade',
                ],
                sortColumnString: $request->validated('sort'),
                defaultSort: [
                    'Descriptions' => 'asc',
                ]
            )
            ->smartPaginate();

        $this->attachMonthlySalaries($designations->getCollection());

        $designations->through(fn(Designation $item) => DesignationResource::make($item));

        return response()->json($designations);
    }

    /**
     * designations.store
     */
    public function store(StoreDesignationRequest $request)
    {
        $validated = $request->validated();

        $latestDesignation = Designation::orderBy('Codes', 'desc')->first();
        $nextCode = $latestDesignation ? str_pad((string) ((int) $latestDesignation->Codes + 1), 5, '0', STR_PAD_LEFT) : '00001';

        $designation = Designation::create([
            'Codes' => $nextCode,
            'Descriptions' => $validated['description'],
            'Status' => $validated['status'],
            'Grade' => $validated['grade'] ?? null,
        ]);

        return new DesignationResource($designation);
    }

    /**
     * designations.show
     */
    public function show(Designation $designation)
    {
        return new DesignationResource($designation);
    }

    /**
     * designations.update
     */
    public function update(UpdateDesignationRequest $request, Designation $designation)
    {
        $validated = $request->validated();

        $designation->update([
            'Descriptions' => $validated['description'],
            'Status' => $validated['status'],
            'Grade' => $validated['grade'] ?? null,
        ]);

        return new DesignationResource($designation);
    }

    /**
     * designations.destroy
     */
    public function destroy(Designation $designation)
    {
        $designation->delete();

        return response()->noContent();
    }

    private function attachMonthlySalaries(Collection $designations): void
    {
        $statuses = $designations->map(fn(Designation $item) => strtoupper(trim((string) $item->Status)));

        $casualSalaries = $statuses->contains('CASUAL') ? $this->casualSalaryMap() : collect();
        $salaryRates = $statuses->intersect(['CONTRACTUAL', 'HONORARIUM'])->isNotEmpty()
            ? $this->salaryRateMap()
            : collect();

        foreach ($designations as $designation) {
            $status = strtoupper(trim((string) $designation->Status));
            $grade = strtoupper(trim((string) $designation->Grade));

            $monthlySalary = match ($status) {
                'CASUAL' => $casualSalaries->get($grade, 0),
                'CONTRACTUAL', 'HONORARIUM' => $salaryRates->get($grade, 0),
                default => 0,
            };

            $designation->setAttribute('monthly_salary', $monthlySalary);
        }
    }

    private function casualSalaryMap(): Collection
    {
        return SalarySchedule::query()
            ->where('Status', 'CASUAL')
            ->where('Steps', 1)
            ->orderBy('EffectivityDate')
            ->orderBy('Tranche')
            ->orderBy('ID')
            ->pluck('Salary', 'Grade')
            ->mapWithKeys(fn($salary, $grade) => [strtoupper(trim((string) $grade)) => (float) $salary]);
    }

    private function salaryRateMap(): Collection
    {
        return Salary::query()
            ->orderByDesc('Step')
            ->orderBy('PMID')
            ->pluck('Rate', 'Grade')
            ->mapWithKeys(fn($rate, $grade) => [strtoupper(trim((string) $grade)) => (float) $rate]);
    }
}
