<?php

namespace App\Http\Controllers;

use App\Enums\CivilStatus;
use App\Enums\Gender;
use App\Models\ActiveEmployee;
use App\Models\SalarySchedule;
use App\Models\Service;
use App\Services\StepIncrementNoticeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StepIncrementNoticeController extends Controller
{
    public function __construct(
        protected StepIncrementNoticeService $stepIncrementNoticeService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'asOfDate' => ['nullable', 'date', 'date_format:m-Y'],
        ]);

        $results = $this->stepIncrementNoticeService->getEligibleEmployees(
            $request->input('asOfDate'),
            $request->boolean('refresh')
        );

        return response()->json($results);
    }

    public function show(string $controlNo): JsonResponse
    {
        $employee = ActiveEmployee::with(['latestService', 'personalInfo'])
            ->where('ControlNo', $controlNo)
            ->whereIn('Status', StepIncrementNoticeService::INCLUDED_STATUS)
            ->firstOrFail();

        $isMale = $employee->Sex === Gender::Male->value;

        $isMarried = $employee->personalInfo?->CivilStatus === CivilStatus::Married->value;

        $honorifics = $isMale ? 'Mr.' : ($isMarried ? 'Mrs.' : 'Ms.');

        $fullname = "{$honorifics} {$employee->Name4}";

        return response()->json([
            'control_no' => $employee->ControlNo,
            'fullname' => $fullname,
            'heading' => "{$honorifics} {$employee->Surname}",
            'position' => $employee->Designation,
            'salary_grade' => $employee->Grades,
            'step' => $employee->Steps,
            'next_step' => $employee->Steps + 1,
            'status' => $employee->Status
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
            ->whereIn('Status', StepIncrementNoticeService::INCLUDED_STATUS)
            ->firstOrFail();

        // TODO: Check if employee is eligible

        // TODO: Prevent step increment if Step is 8 


        $previousService = $employee->latestService;
        if (! $previousService) {
            return response()->json([
                'message' => 'No active service record found for this employee.',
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

        $newSalaryMonth = (float) $salarySchedule->Salary;
        $newSalaryYear = round($newSalaryMonth * 12, 2);
        $newSalaryDay = round(($newSalaryMonth * 12) / 261, 2);

        $newService = DB::transaction(function () use ($previousService, $validated, $newSalaryDay, $newSalaryMonth, $newSalaryYear) {
            // 1. Create new service record with step increment
            $created = Service::create([
                'ControlNo' => $previousService->ControlNo,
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
                'SepDate' => null,
                'SepCause' => null,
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
            ]);

            // 2. Update previous service record
            $previousService->update([
                'SepDate' => $validated['previous_date'],
                'SepCause' => 'STEP INCREMENT',
            ]);

            return $created;
        });

        $effectivityMonth = Carbon::parse($validated['effectivity_date'])->format('m_Y');
        $this->stepIncrementNoticeService->clearCache($effectivityMonth);

        return response()->json([
            'message' => 'Step increment processed successfully.',
            'service' => $newService,
        ]);
    }
}
