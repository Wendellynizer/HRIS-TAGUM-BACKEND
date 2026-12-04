<?php

namespace App\Http\Controllers;

use App\Enums\CivilStatus;
use App\Enums\Gender;
use App\Models\ActiveEmployee;
use App\Models\SalarySchedule;
use App\Models\Service;
use App\Models\SignatoryBudget;
use App\Models\SignatoryMayor;
use App\Services\ServiceRecordService;
use App\Services\StepIncrementNoticeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StepIncrementNoticeController extends Controller
{
    public function __construct(
        protected StepIncrementNoticeService $stepIncrementNoticeService,
        protected ServiceRecordService $serviceRecordService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'filter_date' => ['nullable', 'date_format:m-Y'],
        ]);

        $results = $this->stepIncrementNoticeService->getEligibleEmployees(
            $validated['filter_date'] ?? null
        );

        return response()->json($results);
    }

    public function show(string $controlNo): JsonResponse
    {
        $employee = ActiveEmployee::with(['latestService', 'personalInfo'])
            ->where('ControlNo', $controlNo)
            ->whereIn('Status', StepIncrementNoticeService::ELIGIBLE_STATUS)
            ->firstOrFail();

        $isMale = $employee->Sex === Gender::Male->value;

        $isMarried = $employee->personalInfo?->CivilStatus === CivilStatus::Married->value;

        $honorifics = $isMale ? 'Mr.' : ($isMarried ? 'Mrs.' : 'Ms.');

        $fullname = "{$honorifics} {$employee->Name4}";

        $nextStep = $employee->Steps + 1;

        $nextStepSalary = SalarySchedule::where(function ($query) use ($employee) {
            $query->where('Status', $employee->Status)
                ->orWhere('Status', 'REGULAR:ELECTIVE:CO-TERMINOUS:APPOINTED:TEMPORARY');
        })
            ->where('Grade', $employee->Grades)
            ->where('Steps', $nextStep)
            ->orderByDesc('EffectivityDate')
            ->orderByDesc('Tranche')
            ->value('Salary');

        return response()->json([
            'control_no' => $employee->ControlNo,
            'fullname' => $fullname,
            'heading' => "{$honorifics} {$employee->Surname}",
            'position' => $employee->Designation,
            'salary_grade' => $employee->Grades,
            'step' => $employee->Steps,
            'status' => $employee->Status,
            'current_salary' => (float) $employee->RateMon,
            'next_step' => $nextStep,
            'next_step_salary' => $nextStepSalary,
        ]);
    }

    public function increaseStep(string $controlNo, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'new_step' => ['required', 'integer', 'min:1', 'max:8'],
            'item_no' => ['nullable', 'string'],
            'previous_date' => ['required', 'date'],
            'effectivity_date' => ['required', 'date'],
        ]);

        $employee = ActiveEmployee::with('latestService')
            ->where('ControlNo', $controlNo)
            ->whereIn('Status', StepIncrementNoticeService::ELIGIBLE_STATUS)
            ->firstOrFail();

        $previousService = $employee->latestService;

        if (! $previousService) {
            return response()->json([
                'message' => 'No active service record found for this employee.',
            ], 422);
        }

        if ((int) $previousService->Steps >= 8) {
            return response()->json([
                'message' => 'This employee is already at step 8.',
            ], 422);
        }

        $effectivityMonth = Carbon::parse($validated['effectivity_date'])->format('m-Y');

        if (! $this->stepIncrementNoticeService->isEmployeeEligible($controlNo, $effectivityMonth)) {
            return response()->json([
                'message' => 'This employee is not eligible for a step increment.',
            ], 422);
        }


        // TODO: Fetch the cached salary schedule instead
        $salarySchedule = SalarySchedule::where(function ($query) use ($previousService) {
            $query->where('Status', $previousService->Status)
                ->orWhere('Status', 'REGULAR:ELECTIVE:CO-TERMINOUS:APPOINTED:TEMPORARY');
        })
            ->where('Grade', $previousService->Grades)
            ->where('Steps', $validated['new_step'])
            ->orderByDesc('EffectivityDate')
            ->orderByDesc('Tranche')
            ->first();

        if (! $salarySchedule) {
            return response()->json([
                'message' => "No salary schedule found for Grade {$previousService->Grades} Step {$validated['new_step']}.",
            ], 422);
        }


        $newService = DB::transaction(function () use ($previousService, $validated, $salarySchedule) {

            $newSalaryMonth = (float) $salarySchedule->Salary;
            $newSalaryYear = round($newSalaryMonth * 12, 2);
            $newSalaryDay = round(($newSalaryMonth * 12) / 261, 2);

            $newServiceData = [
                'FromDate' => $validated['effectivity_date'],
                'ToDate' => $previousService->ToDate,
                'DesigCode' => $previousService->DesigCode,
                'Designation' => $previousService->Designation,
                'StatCode' => $previousService->StatCode,
                'Status' => $previousService->Status,
                'OffCode' => $previousService->OffCode,
                'Office' => $previousService->Office,
                'BranCode' => $previousService->BranCode,
                'Branch' => $previousService->Branch,
                'LVRemarks' => $previousService->LVRemarks,
                'RateDay' => $newSalaryDay,
                'RateMon' => $newSalaryMonth,
                'RateYear' => $newSalaryYear,
                'SepDate' => '',
                'SepCause' => '',
                'AppCode' => $previousService->AppCode,
                'DivCode' => $previousService->DivCode,
                'Divisions' => $previousService->Divisions,
                'SecCode' => $previousService->SecCode,
                'Sections' => $previousService->Sections,
                'PlantCode' => $previousService->PlantCode,
                'Renew' => $previousService->Renew,
                'Grades' => $previousService->Grades,
                'Steps' => (string) $validated['new_step'],
                'Charges' => $previousService->Charges,
            ];

            $created = $this->serviceRecordService->createServiceRecord($previousService->ControlNo, $newServiceData);

            // update previous data
            $previousService->update([
                'SepDate' => Carbon::parse($validated['effectivity_date'])->format('m/d/Y'),
                'SepCause' => 'STEP INCREMENT',
            ]);

            return $created;
        });


        return response()->json([
            'message' => 'Step increment processed successfully.',
            'service' => $newService,
        ]);
    }

    public function printStepIncrementNotices(Request $request)
    {
        $validated = $request->validate([
            'control_no' => ['required', 'array', 'min:1'],
            'control_no.*' => ['required', 'string', 'distinct'],
        ]);


        $mayor = SignatoryMayor::getSignatoryMayorName();
        $budgetOfficer = SignatoryBudget::getName();

        $employees = ActiveEmployee::select([
            'ControlNo',
            'Name4 as fullname',
            'Surname as lastname',
            'Designation as designation',
            'Sex as sex',
            'Grades as grade',
            'Steps as step',
            'RateMon as current_monthly_salary',
        ])
            ->withMin([
                'services as effectivity_date' => fn($query) => $query
                    ->whereColumn('xService.Grades', 'vwActive.Grades')
                    ->whereColumn('xService.Steps', 'vwActive.Steps'),
            ], 'FromDate')
            ->with([
                'services' => fn($query) => $query
                    ->select(['ControlNo', 'RateMon', 'SepDate', 'FromDate'])
                    ->where('SepCause', 'STEP INCREMENT')
                    ->orderByDesc('FromDate')
                    ->limit(1),
            ])
            ->whereIn('ControlNo', $validated['control_no'])
            ->orderBy('Surname')
            ->get()
            ->map(function ($employee) {
                $previousService = $employee->services->first();
                $currentStep = (int) $employee->step;
                $previousSalary = $currentStep === 1
                    ? $employee->current_monthly_salary
                    : $previousService?->RateMon;

                $employee->prev_step = max(1, $currentStep - 1);
                $employee->previous_monthly_salary = $previousSalary;
                $employee->prev_date = $previousService?->SepDate
                    ?? ($employee->effectivity_date
                        ? Carbon::parse($employee->effectivity_date)->subDay()->toDateString()
                        : null);
                $employee->salary_difference = round(
                    (float) $employee->current_monthly_salary - (float) $previousSalary,
                    2
                );
                unset($employee->services);

                return $employee;
            });


        return response()->json([
            'mayor' => $mayor,
            'budget_officer' => $budgetOfficer,
            'employees' => $employees,
        ]);
    }
}
