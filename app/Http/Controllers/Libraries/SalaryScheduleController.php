<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\SalarySchedules\StoreSalaryScheduleRequest;
use App\Http\Requests\Libraries\SalarySchedules\UpdateSalaryScheduleRequest;
use App\Http\Requests\PaginationRequest;
use App\Models\SalarySchedule;
use App\Services\ActivityLoggerService;
use App\Services\SalaryScheduleService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalaryScheduleController extends Controller
{
    /**
     * salary-schedules.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $status = $request->input('status');
        $tranche = $request->input('tranche') ?: SalarySchedule::whereNotNull('Tranche')
            ->orderByDesc('EffectivityDate')
            ->orderByDesc('Tranche')
            ->value('Tranche');

        $paginated = SalarySchedule::query()
            ->select('Status', 'Grade', 'Tranche', 'EffectivityDate')
            ->when(! blank($status), fn($q) => $q->where('Status', $status))
            ->when(! blank($tranche), fn($q) => $q->where('Tranche', $tranche))
            ->groupBy('Status', 'Grade', 'Tranche', 'EffectivityDate')
            ->orderByDesc('Status')
            ->orderByRaw('TRY_CAST(Grade AS INT), Grade')
            ->apiPaginate($request);

        $items = $paginated->getCollection();

        if ($items->isNotEmpty()) {
            $stepsGrouped = SalarySchedule::query()
                ->whereIn('Status', $items->pluck('Status')->unique())
                ->whereIn('Grade', $items->pluck('Grade')->unique())
                ->when(! blank($tranche), fn($q) => $q->where('Tranche', $tranche))
                ->get()
                ->groupBy(function ($row) {
                    $eff = $row->EffectivityDate instanceof \DateTimeInterface
                        ? $row->EffectivityDate->format('Y-m-d')
                        : ($row->EffectivityDate ? substr((string) $row->EffectivityDate, 0, 10) : '');

                    return "{$row->Status}|{$row->Grade}|{$row->Tranche}|{$eff}";
                });

            $paginated->setCollection($items->map(function ($item) use ($stepsGrouped) {
                $effectivityDate = $item->EffectivityDate instanceof \DateTimeInterface
                    ? $item->EffectivityDate->format('Y-m-d')
                    : ($item->EffectivityDate ? substr((string) $item->EffectivityDate, 0, 10) : null);

                $groupKey = "{$item->Status}|{$item->Grade}|{$item->Tranche}|" . ($effectivityDate ?? '');
                $steps = $stepsGrouped->get($groupKey, collect());

                $formatted = [
                    'status' => $item->Status,
                    'salary_grade' => $item->Grade,
                    'tranche' => $item->Tranche !== null ? (int) $item->Tranche : null,
                    'effectivity_date' => $effectivityDate,
                ];

                for ($i = 1; $i <= 8; $i++) {
                    $formatted['step' . $i] = 0.00;
                }

                foreach ($steps as $step) {
                    if (isset($step->Steps) && $step->Steps >= 1 && $step->Steps <= 8) {
                        $formatted['step' . $step->Steps] = (float) $step->Salary;
                    }
                }

                return $formatted;
            }));
        }

        $tranches = SalarySchedule::query()
            ->select('Tranche', 'EffectivityDate')
            ->distinct()
            ->orderBy('Tranche')
            ->orderBy('EffectivityDate')
            ->get()
            ->map(function ($item) {
                $trancheLabel = ! blank($item->Tranche)
                    ? "Tranche {$item->Tranche}"
                    : 'Tranche 3';

                $formattedDate = $item->EffectivityDate
                    ? Carbon::parse($item->EffectivityDate)->format('M j, Y')
                    : null;

                return $formattedDate ? "{$trancheLabel} - {$formattedDate}" : $trancheLabel;
            })
            ->unique()
            ->values()
            ->all();

        $statuses = SalarySchedule::query()
            ->whereNotNull('Status')
            ->where('Status', '!=', '')
            ->distinct()
            ->orderByDesc('Status')
            ->pluck('Status')
            ->values()
            ->all();

        return response()->json(array_merge($paginated->toArray(), [
            'tranches' => $tranches,
            'statuses' => $statuses,
        ]));
    }

    /**
     * salary-schedules.show
     */
    public function show(Request $request, SalaryScheduleService $service, string $employeeStatus, string $grade): JsonResponse
    {
        $tranche = $request->input('tranche') ? (int) $request->input('tranche') : null;
        $effectivityDate = $request->input('effectivity_date') ?: $request->input('effectivityDate');

        $formatted = $service->getSchedule($employeeStatus, $grade, $tranche, $effectivityDate);

        return response()->json($formatted);
    }

    /**
     * salary-schedules.store
     */
    public function store(StoreSalaryScheduleRequest $request, SalaryScheduleService $service): JsonResponse
    {
        $createdCount = $service->createSchedules($request->validated());

        return response()->json([
            'message' => 'Salary schedules created successfully',
            'count' => $createdCount,
        ], 201);
    }

    /**
     * salary-schedules.update
     */
    public function update(
        UpdateSalaryScheduleRequest $request,
        SalaryScheduleService $service,
        string $status,
        string $grade,
        int $tranche,
        string $effectivityDate
    ): JsonResponse {
        $service->updateSchedule($status, $grade, $tranche, $effectivityDate, $request->validated());

        return response()->json(['message' => 'Salary schedule updated successfully']);
    }

    /**
     * salary-schedules.destroy
     * POST /salary-schedules/{status}/{grade}/{tranche}/{effectivityDate}/delete
     */
    public function destroy(
        SalaryScheduleService $service,
        string $status,
        string $grade,
        int $tranche,
        string $effectivityDate
    ): JsonResponse {
        $deleted = $service->deleteSchedule($status, $grade, $tranche, $effectivityDate);

        return response()->json(['message' => 'Salary schedule deleted', 'deleted_count' => $deleted]);
    }
}
