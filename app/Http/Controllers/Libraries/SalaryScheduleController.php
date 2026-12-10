<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\SalarySchedules\StoreSalaryScheduleRequest;
use App\Http\Requests\Libraries\SalarySchedules\UpdateSalaryScheduleRequest;
use App\Http\Requests\PaginationRequest;
use App\Models\SalarySchedule;
use App\Services\SalaryScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SalaryScheduleController extends Controller
{
    private const LEGACY_ID = 'legacy';
    private const FILTER_CACHE_KEY = 'salary_schedule_issuance_filters';
    private const FILTER_CACHE_TTL = 300;

    /**
     * salary-schedules.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $issuance = $this->resolveIssuanceFilter($request->input('issuance'));
        $grade = $request->input('grade');

        $query = SalarySchedule::query()
            ->select([
                'Status',
                'Grade',
                'Tranche',
                'EffectivityDate',
                'IssuanceReference',
                DB::raw("MAX(CASE WHEN Steps = 1 THEN Salary END) as step1"),
                DB::raw("MAX(CASE WHEN Steps = 2 THEN Salary END) as step2"),
                DB::raw("MAX(CASE WHEN Steps = 3 THEN Salary END) as step3"),
                DB::raw("MAX(CASE WHEN Steps = 4 THEN Salary END) as step4"),
                DB::raw("MAX(CASE WHEN Steps = 5 THEN Salary END) as step5"),
                DB::raw("MAX(CASE WHEN Steps = 6 THEN Salary END) as step6"),
                DB::raw("MAX(CASE WHEN Steps = 7 THEN Salary END) as step7"),
                DB::raw("MAX(CASE WHEN Steps = 8 THEN Salary END) as step8"),
            ])
            ->when(
                $issuance['is_legacy'] ?? false,
                fn($q) => $q->whereNull('IssuanceReference')->whereNull('Tranche'),
                fn($q) => $q
                    ->when(
                        $issuance['issuance_reference'] ?? null,
                        fn($q, $ref) => $q->where('IssuanceReference', $ref)
                    )
                    ->when(
                        $issuance['tranche'] ?? null,
                        fn($q, $t) => $q->where('Tranche', $t)
                    )
            )
            ->when($grade, fn($q, $g) => $q->where('Grade', $g))
            ->groupBy('Status', 'Grade', 'Tranche', 'EffectivityDate', 'IssuanceReference')
            ->orderBy('Grade');

        $paginated = $query->smartPaginate($request);

        return response()->json([
            'issuance_tranche_filter' => $this->getIssuanceTrancheLookup(),
            'statuses' => (new SalarySchedule)->statuses(),
            'data' => $paginated,
        ]);
    }

    /**
     * salary-schedules.show
     */
    public function show(Request $request, SalaryScheduleService $service, string $employeeStatus, string $grade): JsonResponse
    {
        $issuance = $this->resolveIssuanceFilter($request->input('issuance'));
        $effectivityDate = $request->input('effectivity_date');

        $tranche = $issuance['tranche'] ?? null;
        $issuanceReference = $issuance['issuance_reference'] ?? null;
        $isLegacy = $issuance['is_legacy'] ?? false;

        $formatted = $service->getSchedule($employeeStatus, $grade, $tranche, $effectivityDate, $issuanceReference, $isLegacy);

        return response()->json($formatted);
    }

    /**
     * salary-schedules.store
     */
    public function store(StoreSalaryScheduleRequest $request, SalaryScheduleService $service): JsonResponse
    {
        $createdCount = $service->createSchedules($request->validated());

        self::clearFilterCache();

        return response()->json([
            'message' => 'Salary schedules created successfully',
            'count' => $createdCount,
        ], 201);
    }

    /**
     * salary-schedules.update (bulk)
     */
    public function update(
        UpdateSalaryScheduleRequest $request,
        SalaryScheduleService $service
    ): JsonResponse {
        $validated = $request->validated();
        $issuance = $this->resolveIssuanceFilter($validated['issuance']);

        $updatedCount = $service->bulkUpdateSchedules(
            $issuance,
            $validated['effectivity_date'],
            $validated['salary_schedules']
        );

        self::clearFilterCache();

        return response()->json([
            'message' => 'Salary schedules updated successfully',
            'updated_count' => $updatedCount,
        ]);
    }

    /**
     * salary-schedules.destroy
     */
    public function destroy(
        Request $request,
        SalaryScheduleService $service
    ): JsonResponse {
        $validated = $request->validate([
            'issuance' => ['required', 'string'],
            'status' => ['required', 'string'],
            'grade' => ['required', 'string'],
            'step' => ['nullable', 'string', 'in:1,2,3,4,5,6,7,8'],
        ]);

        $issuance = $this->resolveIssuanceFilter($validated['issuance']);

        $deleted = $service->deleteSchedule(
            $issuance,
            $validated['status'],
            $validated['grade'],
            $validated['step'] ?? null
        );

        self::clearFilterCache();

        return response()->json([
            'message' => 'Salary schedule deleted successfully',
            'deleted_count' => $deleted,
        ]);
    }

    /**
     * Resolve the issuance filter param into query constraints.
     *
     * Accepts either "legacy" or a deterministic hash produced by getIssuanceTrancheLookup().
     * Falls back to the current-year tranche when nothing is provided.
     */
    private function resolveIssuanceFilter(?string $issuance): array
    {
        if (blank($issuance)) {
            return (new SalarySchedule)->getCurrentTranche() ?? [];
        }

        $decoded = urldecode($issuance);

        if ($decoded === self::LEGACY_ID) {
            return ['is_legacy' => true];
        }

        $lookup = collect($this->getIssuanceTrancheLookup());
        $match = $lookup->firstWhere('value', $decoded);

        if ($match) {
            return [
                'issuance_reference' => $match['issuance_reference'],
                'tranche' => $match['tranche'],
            ];
        }

        return (new SalarySchedule)->getCurrentTranche() ?? [];
    }

    /**
     * Cached list of distinct IssuanceReference + Tranche combinations.
     *
     * Each entry carries a deterministic hash id the frontend can send back
     * as the `issuance` query param to filter the index.
     *
     * @return array<int, array{value: string, label: string, issuance_reference: string|null, tranche: int|null}>
     */
    private function getIssuanceTrancheLookup(): array
    {
        return Cache::remember(self::FILTER_CACHE_KEY, self::FILTER_CACHE_TTL, function () {
            return SalarySchedule::query()
                ->select('IssuanceReference', 'Tranche')
                ->distinct()
                ->get()
                ->map(function ($row) {
                    $ref = $row->IssuanceReference;
                    $tranche = $row->Tranche;

                    if (blank($ref) && blank($tranche)) {
                        return [
                            'value' => self::LEGACY_ID,
                            'label' => 'Tranche 3',
                            'issuance_reference' => null,
                            'tranche' => null,
                        ];
                    }

                    return [
                        'value' => md5($ref . '|' . $tranche),
                        'label' => "{$ref} — Tranche {$tranche}",
                        'issuance_reference' => $ref,
                        'tranche' => (int) $tranche,
                    ];
                })
                ->toArray();
        });
    }

    /**
     * Bust the issuance filter cache after writes.
     */
    public static function clearFilterCache(): void
    {
        Cache::forget(self::FILTER_CACHE_KEY);
    }
}
