<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaginationRequest;
use App\Models\ActiveEmployee;
use App\Models\SalarySchedule;
use App\Models\Service;
use App\Models\SignatoryBudget;
use App\Models\SignatoryMayor;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalaryAdjustmentNoticeController extends Controller
{
    private const REGULAR_STATUS = ['REGULAR', 'PERMANENT', 'ELECTIVE', 'CO-TERMINOUS', 'APPOINTED', 'TEMPORARY'];

    private const ELIGIBLE_STATUS = [...self::REGULAR_STATUS, 'CASUAL'];

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:all,regular,casual'],
        ]);

        $status = $validated['status'] ?? 'all';

        $employees = ActiveEmployee::query()
            ->select(
                'ControlNo as control_no',
                'Name1 as fullname',
                'Designation as designation'
            )
            ->whereIn('Status', self::ELIGIBLE_STATUS)
            ->when($status === 'regular', function ($query) {
                return $query->whereIn('Status', self::REGULAR_STATUS);
            })
            ->when($status === 'casual', function ($query) {
                return $query->where('Status', 'CASUAL');
            })
            ->orderBy('Name1')
            ->smartPaginate();

        return response()->json($employees);
    }

    /**
     * Get print NOSA details.
     */
    public function getPrintNosaDetails(Request $request)
    {
        $validated = $request->validate([
            'control_no' => ['required', 'array', 'min:1'],
            'control_no.*' => ['required', 'string', 'distinct']
        ]);

        $budgetOfficer = SignatoryBudget::first()->FName;
        $mayor = SignatoryMayor::first()->FName;

        $employees = ActiveEmployee::with('latestService')
            ->whereIn('ControlNo', $validated['control_no'])
            ->get()
            ->map(function ($emp) use ($budgetOfficer, $mayor) {
                $service = $emp->latestService;

                return [
                    'mayor' => $mayor,
                    'budget_officer' => $budgetOfficer,
                    'control_no' => $emp->ControlNo,
                    'surname' => $emp->Surname,
                    'firstname' => $emp->Firstname,
                    'middlename' => $emp->MIddlename,
                    'name' => $emp->Name4,
                    'sex' => $emp->Sex,
                    // 'status' => $emp->Status,
                    // 'office' => $emp->Office,
                    // 'divisions' => $emp->Divisions,
                    // 'sections' => $emp->Sections,
                    // 'designation' => $emp->Designation,
                    // 'desig_code' => $emp->DesigCode,
                    // 'grade' => $emp->Grades,
                    // 'step' => $emp->Steps,
                    // 'rate_month' => (float) $emp->RateMon,
                    // 'from_date' => $emp->FromDate?->format('Y-m-d'),
                    // 'to_date' => $emp->ToDate?->format('Y-m-d'),
                    'address' => $emp->Address,
                    'latest_service' => $service ? [
                        // 'pmid' => $service->PMID,
                        'from_date' => $service->FromDate ? substr((string) $service->FromDate, 0, 10) : null,
                        'to_date' => $service->ToDate ? substr((string) $service->ToDate, 0, 10) : null,
                        'designation' => $service->Designation,
                        'status' => $service->Status,
                        'office' => $service->Office,
                        'branch' => $service->Branch,
                        'divisions' => $service->Divisions,
                        'sections' => $service->Sections,
                        'grade' => $service->Grades,
                        'step' => $service->Steps,
                        // 'rate_day' => (float) $service->RateDay,
                        'rate_month' => (float) $service->RateMon,
                        // 'rate_year' => (float) $service->RateYear,
                    ] : null,
                ];
            });

        return response()->json($employees);
    }

    /**
     * Update salary.
     */
    public function updateAllSalary(Request $request)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:REGULAR:ELECTIVE:CO-TERMINOUS:APPOINTED:TEMPORARY,CASUAL'],
        ]);

        $currentSalarySchedule = (new SalarySchedule)->getCurrentSalaraySchedule();
        if ($currentSalarySchedule->isEmpty()) {
            return response()->json([
                'message' => 'No active salary schedule found.',
            ], 404);
        }

        $effectivityDate = $currentSalarySchedule->first()->EffectivityDate;
        $dayBeforeEffectivityDate = Carbon::parse($effectivityDate)->subDay()->format('Y-m-d');

        $schedules = $currentSalarySchedule->keyBy(fn($item) => "{$item->Status}_{$item->Grade}_{$item->Steps}");


        $isRegular = $validated['status'] === 'REGULAR:ELECTIVE:CO-TERMINOUS:APPOINTED:TEMPORARY';
        if ($isRegular) {
            $statuses = ['REGULAR', 'PERMANENT', 'ELECTIVE', 'CO-TERMINOUS', 'APPOINTED', 'TEMPORARY'];
            $latestRecords = ActiveEmployee::with('latestService')
                ->whereIn('Status', $statuses)
                ->get()
                ->pluck('latestService')
                ->filter(fn($service) => $service && $service->FromDate < $effectivityDate);
        } else {
            // Latest Service record per ControlNo where Status is CASUAL
            $latestRecords = Service::where('Status', 'CASUAL')
                ->whereIn('PMID', function ($query) use ($effectivityDate) {
                    $query->selectRaw('MAX(PMID)')
                        ->from('xService')
                        ->where('Status', 'CASUAL')
                        ->where('FromDate', '<', $effectivityDate)
                        ->groupBy('ControlNo');
                })
                ->get();
        }

        $processedCount = DB::transaction(function () use ($latestRecords, $schedules, $effectivityDate, $dayBeforeEffectivityDate, $validated) {
            $newServices = [];
            $oldServicePmids = [];

            foreach ($latestRecords as $latest) {
                $matched = $schedules->get("{$latest->Status}_{$latest->Grades}_{$latest->Steps}");

                $rateMonth = (float) ($matched?->Salary ?? $latest->RateMon);
                $rateYear = round($rateMonth * 12, 2);
                $rateDay = round(($rateMonth * 12) / 261, 2);

                $newServices[] = [
                    'ControlNo' => $latest->ControlNo,
                    'FromDate' => $effectivityDate,
                    'ToDate' => $latest->ToDate,
                    'DesigCode' => $latest->DesigCode,
                    'Designation' => $latest->Designation,
                    'StatCode' => $latest->StatCode,
                    'Status' => $latest->Status,
                    'OffCode' => $latest->OffCode,
                    'Office' => $latest->Office,
                    'BranCode' => $latest->BranCode,
                    'Branch' => $latest->Branch,
                    'LVRemarks' => $latest->LVRemarks,
                    'RateDay' => $rateDay,
                    'RateMon' => $rateMonth,
                    'RateYear' => $rateYear,
                    'SepDate' => null,
                    'SepCause' => null,
                    'AppCode' => $latest->AppCode,
                    'DivCode' => $latest->DivCode,
                    'Divisions' => $latest->Divisions,
                    'SecCode' => $latest->SecCode,
                    'Sections' => $latest->Sections,
                    'PlantCode' => $latest->PlantCode,
                    'Renew' => $latest->Renew,
                    'Grades' => $latest->Grades,
                    'Steps' => $latest->Steps,
                    'Charges' => $latest->Charges,
                ];

                $oldServicePmids[] = $latest->PMID;
            }

            // Bulk insert new records in chunks of 500
            foreach (array_chunk($newServices, 500) as $chunk) {
                Service::insert($chunk);
            }

            // Bulk update old records in chunks of 500
            foreach (array_chunk($oldServicePmids, 500) as $chunk) {
                Service::whereIn('PMID', $chunk)->update([
                    'ToDate' => $dayBeforeEffectivityDate,
                    'SepDate' => $dayBeforeEffectivityDate,
                    'SepCause' => 'SALARY ADJUSTMENT',
                ]);
            }

            $count = count($newServices);

            if ($count > 0) {
                $causer = auth()->user();
                $causerName = $causer?->getFullName() ?: ($causer?->name ?? 'System');

                activity('Service Record')
                    ->causedBy($causer)
                    ->withProperties([
                        'causer_name' => $causerName,
                        'status_group' => $validated['status'],
                        'effectivity_date' => $effectivityDate,
                        'records_count' => $count,
                    ])
                    ->log("{$causerName} batch updated salary adjustment for {$validated['status']} ({$effectivityDate}) affecting {$count} records.");
            }

            return $count;
        });


        return response()->json([
            'message' => 'Salary adjustment processed successfully',
            'affected_rows' => $processedCount,
        ]);
    }

    /**
     * Update single employee salary.
     */
    public function updateSalary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'control_no' => ['required', 'string'],
        ]);

        $currentSalarySchedule = (new SalarySchedule)->getCurrentSalaraySchedule();
        if ($currentSalarySchedule->isEmpty()) {
            return response()->json([
                'message' => 'No active salary schedule found.',
            ], 404);
        }

        $effectivityDate = $currentSalarySchedule->first()->EffectivityDate;
        $dayBeforeEffectivityDate = Carbon::parse($effectivityDate)->subDay()->format('Y-m-d');

        $latest = Service::where('ControlNo', $validated['control_no'])
            ->orderByDesc('FromDate')
            ->orderByDesc('PMID')
            ->first();

        if (!$latest) {
            return response()->json([
                'message' => 'No service record found for this employee.',
            ], 404);
        }

        if ($latest->FromDate >= $effectivityDate) {
            return response()->json([
                'message' => 'Employee salary already adjusted for this effectivity date.',
            ], 422);
        }

        $schedules = $currentSalarySchedule->keyBy(fn($item) => "{$item->Status}_{$item->Grade}_{$item->Steps}");
        $matched = $schedules->get("{$latest->Status}_{$latest->Grades}_{$latest->Steps}");

        $rateMonth = (float) ($matched?->Salary ?? $latest->RateMon);
        $rateYear = round($rateMonth * 12, 2);
        $rateDay = round(($rateMonth * 12) / 261, 2);

        $newService = DB::transaction(function () use ($latest, $effectivityDate, $dayBeforeEffectivityDate, $rateMonth, $rateYear, $rateDay) {
            $created = Service::create([
                'ControlNo' => $latest->ControlNo,
                'FromDate' => $effectivityDate,
                'ToDate' => $latest->ToDate,
                'DesigCode' => $latest->DesigCode,
                'Designation' => $latest->Designation,
                'StatCode' => $latest->StatCode,
                'Status' => $latest->Status,
                'OffCode' => $latest->OffCode,
                'Office' => $latest->Office,
                'BranCode' => $latest->BranCode,
                'Branch' => $latest->Branch,
                'LVRemarks' => $latest->LVRemarks,
                'RateDay' => $rateDay,
                'RateMon' => $rateMonth,
                'RateYear' => $rateYear,
                'SepDate' => null,
                'SepCause' => null,
                'AppCode' => $latest->AppCode,
                'DivCode' => $latest->DivCode,
                'Divisions' => $latest->Divisions,
                'SecCode' => $latest->SecCode,
                'Sections' => $latest->Sections,
                'PlantCode' => $latest->PlantCode,
                'Renew' => $latest->Renew,
                'Grades' => $latest->Grades,
                'Steps' => $latest->Steps,
                'Charges' => $latest->Charges,
            ]);

            $latest->update([
                'ToDate' => $dayBeforeEffectivityDate,
                'SepDate' => $dayBeforeEffectivityDate,
                'SepCause' => 'SALARY ADJUSTMENT',
            ]);

            return $created;
        });

        return response()->json([
            'message' => 'Salary adjustment processed successfully',
            'data' => $newService,
        ]);
    }
}
