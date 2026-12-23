<?php

namespace App\Http\Controllers;

use App\Enums\PlantCodeType;
use App\Http\Requests\Appointment\StoreAppointmentRequest;
use App\Http\Requests\Appointment\UpdateAppointmentRequest;
use App\Models\Service;
use App\Services\AppointmentService;
use App\Services\ServiceRecordService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;


class AppointmentController extends Controller
{
    public function __construct(
        protected AppointmentService $appointmentService,
        protected ServiceRecordService $serviceRecordService,
    ) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(PlantCodeType::class)],
            'plant_code' => ['nullable', 'string'],
            'office' => ['nullable', 'string'],
            'division' => ['nullable', 'string'],
            'section' => ['nullable', 'string'],
            'charge' => [
                'nullable',
                'string',
                Rule::prohibitedIf($request->input('status') === PlantCodeType::Casual->value),
            ],
        ]);

        $type = PlantCodeType::from($validated['status']);
        $resourceClass = $type->resourceClass();

        $plantCodes = $type->modelClass()::query()
            ->with([
                'services' => fn($q) => $q->forCharge($validated['charge'] ?? null),
                'departmentHead:office,full_name,designation',
            ])
            ->filterPlacement($validated)
            ->orderByDesc('PMID')
            ->smartPaginate();

        return $resourceClass::collection($plantCodes);
    }

    public function show(Request $request, int $plantCodeId)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(PlantCodeType::class)],
            'charge' => [
                'nullable',
                'string',
                Rule::prohibitedIf($request->input('status') === PlantCodeType::Casual->value),
            ],
        ]);

        $type = PlantCodeType::from($validated['status']);
        $resourceClass = $type->resourceClass();

        $record = $type->modelClass()::query()
            ->with([
                'services' => fn($q) => $q->forCharge($validated['charge'] ?? null),
                'departmentHead:office,full_name,designation',
            ])
            ->where('PMID', $plantCodeId)
            ->firstOrFail();

        return $resourceClass::make($record);
    }

    public function create(StoreAppointmentRequest $request)
    {
        $validated = $request->validated();
        $employeeType = PlantCodeType::from($validated['status']);

        $createdAppointment = $this->appointmentService->create($validated, $request->user()?->id);

        return $employeeType->resourceClass()::collection($createdAppointment);
    }

    public function update(UpdateAppointmentRequest $request, int $plantCodeId)
    {
        $validated = $request->validated();
        $employeeType = PlantCodeType::from($validated['status']);
        $modelClass = $employeeType->modelClass();

        $appointments = collect($validated['appointments'])->map(function (array $appointment): array {
            $fromDate = Carbon::parse($appointment['appointment_period']['from']);
            $toDate = Carbon::parse($appointment['appointment_period']['to']);
            $separationDate = filled($appointment['separation_date'] ?? null)
                ? Carbon::parse($appointment['separation_date'])
                : null;

            return [
                ...$appointment,
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'previous_to_date' => $fromDate->copy()->subDay(),
                'separation_date' => $separationDate,
                'separation_cause' => $appointment['separation_cause'] ?? '',
            ];
        });
        $employeeControlNo = $appointments->pluck('control_no')->unique()->values();

        [$fundName, $officeName, $divisionName, $sectionName, $designationMap] = $this->appointmentService->resolveReferenceLabels(
            $validated,
            $appointments,
        );

        $newPlantCode = DB::transaction(function () use (
            $validated,
            $appointments,
            $employeeControlNo,
            $employeeType,
            $modelClass,
            $plantCodeId,
            $fundName,
            $officeName,
            $divisionName,
            $sectionName,
            $designationMap,
        ): string {
            $existing = $modelClass::query()
                ->where('PMID', $plantCodeId)
                ->firstOrFail();

            $oldPlantCode = (string) $existing->PlantCode;
            $newPlantCode = filled($validated['plant_code'] ?? null)
                ? $validated['plant_code']
                : $oldPlantCode;

            if ($newPlantCode !== $oldPlantCode && $modelClass::query()->where('PlantCode', $newPlantCode)->exists()) {
                throw ValidationException::withMessages([
                    'plant_code' => ["Plant code '{$newPlantCode}' already exists."],
                ]);
            }

            $this->appointmentService->checkValidAppointmentPeriod($appointments, $employeeType, $oldPlantCode);

            $modelClass::query()
                ->where('PMID', $plantCodeId)
                ->delete();

            if ($oldPlantCode !== '') {
                Service::query()
                    ->where('Status', $employeeType->value)
                    ->where('PlantCode', $oldPlantCode)
                    ->delete();
            }

            $dateIssued = Carbon::parse($validated['date_issued'])->format('Y-m-d H:i:s');
            $datePrepared = Carbon::parse($validated['date_prepared'])->format('Y-m-d H:i:s');

            $header = [
                'PlantCode' => $newPlantCode,
                'OffCode' => $validated['office_code'],
                'Office' => $officeName,
                'DivCode' => $validated['division_code'],
                'Divisions' => $divisionName,
                'SecCode' => $validated['section_code'],
                'Sections' => $sectionName,
                'FundCode' => $validated['fund_code'],
                'Funds' => $fundName,
                'HRM' => $validated['hrm'],
                'Mayor' => $validated['mayor'],
                'Head1' => $validated['head'] ?? '',
                'Head2' => '',
                'DateIssued' => $dateIssued,
                'DateIssued2' => $dateIssued,
                'DatePrepared' => $datePrepared,
                'Remarks' => '',
            ];

            if ($employeeType === PlantCodeType::Contractual || $employeeType === PlantCodeType::Honorarium) {
                $header['Heading'] = $employeeType === PlantCodeType::Contractual
                    ? ($validated['heading'] ?? '')
                    : '';
            }

            $modelClass::create($header);

            $latestFromDate = $appointments->max('from_date')->format('Y-m-d');

            $previousServicesByControlNo = Service::query()
                ->whereIn('ControlNo', $employeeControlNo)
                ->where('FromDate', '<', $latestFromDate)
                ->orderByDesc('FromDate')
                ->orderByDesc('PMID')
                ->get(['PMID', 'ControlNo', 'FromDate', 'ToDate', 'Status'])
                ->groupBy('ControlNo');

            $statusCode = $employeeType->statusCode();
            $statusName = $employeeType->value;
            $natureOfAppointment = trim((string) ($validated['nature_of_appointment'] ?? ''));
            $charges = $this->appointmentService->resolveChargesValue($employeeType, $validated['charge'] ?? null);
            $serviceRowsToInsert = [];

            foreach ($appointments as $appointment) {
                $priorServices = $previousServicesByControlNo->get($appointment['control_no'])
                    ?->filter(fn(Service $record) => $record->FromDate !== null && $record->FromDate->lt($appointment['from_date']));

                if (! empty($appointment['prior_pmid'])) {
                    Service::query()
                        ->where('PMID', (int) $appointment['prior_pmid'])
                        ->where('ControlNo', $appointment['control_no'])
                        ->update([
                            'ToDate' => $appointment['previous_to_date']->format('Y-m-d'),
                            'SepDate' => $appointment['separation_date']?->format('Y-m-d'),
                            'SepCause' => $appointment['separation_cause'],
                        ]);
                } elseif ($appointment['separation_date'] !== null && ($previousService = $priorServices?->first())) {
                    Service::query()
                        ->where('PMID', $previousService->PMID)
                        ->update([
                            'ToDate' => $appointment['separation_date']->copy()->subDay()->format('Y-m-d'),
                            'SepDate' => $appointment['separation_date']->format('Y-m-d'),
                            'SepCause' => $appointment['separation_cause'],
                        ]);
                }

                $serviceRowsToInsert[] = [
                    'ControlNo' => $appointment['control_no'],
                    'FromDate' => $appointment['from_date']->format('Y-m-d'),
                    'ToDate' => $appointment['to_date']->format('Y-m-d'),
                    'DesigCode' => $designationMap->get($appointment['designation']),
                    'Designation' => $appointment['designation'],
                    'StatCode' => $statusCode,
                    'Status' => $statusName,
                    'OffCode' => $validated['office_code'],
                    'Office' => $officeName,
                    'BranCode' => '00001',
                    'Branch' => 'LGU-TAGUM',
                    'LVRemarks' => '',
                    'RateDay' => $appointment['rate_day'],
                    'RateMon' => $appointment['rate_monthly'],
                    'RateYear' => $appointment['rate_yearly'],
                    'SepDate' => null,
                    'SepCause' => '',
                    'AppCode' => 1,
                    'DivCode' => $validated['division_code'],
                    'Divisions' => $divisionName,
                    'SecCode' => $validated['section_code'],
                    'Sections' => $sectionName,
                    'PlantCode' => $newPlantCode,
                    'Renew' => filled($appointment['renew'] ?? null)
                        ? $appointment['renew']
                        : $this->appointmentService->resolveRenewValue($employeeType, $natureOfAppointment, $priorServices),
                    'Grades' => $appointment['salary_grade'] ?? '',
                    'Steps' => $appointment['step'] ?? '',
                    'Charges' => $charges,
                ];
            }

            $this->serviceRecordService->createBulkServiceRecords($serviceRowsToInsert);

            return $newPlantCode;
        });

        $updated = $modelClass::query()
            ->with([
                'services',
                'departmentHead:office,full_name,designation',
            ])
            ->where('PlantCode', $newPlantCode)
            ->firstOrFail();

        return $employeeType->resourceClass()::make($updated);
    }


    public function destroy(Request $request, int $plantCodeId)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(PlantCodeType::class)],
        ]);

        $type = PlantCodeType::from($validated['status']);

        [$deletedServices, $deletedPlantCodes] = DB::transaction(function () use ($type, $plantCodeId): array {
            $record = $type->modelClass()::query()
                ->where('PMID', $plantCodeId)
                ->firstOrFail();

            $deletedServices = filled($record->PlantCode)
                ? Service::query()
                ->where('Status', $type->value)
                ->where('PlantCode', $record->PlantCode)
                ->delete()
                : 0;

            $deletedPlantCodes = $type->modelClass()::query()
                ->where('PMID', $plantCodeId)
                ->delete();

            return [$deletedServices, $deletedPlantCodes];
        });

        return response()->json([
            'message' => 'Appointment batch deleted successfully.',
            'deleted_services' => $deletedServices,
            'deleted_plant_codes' => $deletedPlantCodes,
        ]);
    }
}
