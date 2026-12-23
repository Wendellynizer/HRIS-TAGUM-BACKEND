<?php

namespace App\Services;

use App\Actions\GeneratePlantCode;
use App\Enums\DraftModule;
use App\Enums\PlantCodeType;
use App\Models\Designation;
use App\Models\Division;
use App\Models\Fund;
use App\Models\Office;
use App\Models\Section;
use App\Models\Service;
use App\Services\Drafts\DraftService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    public function __construct(
        private readonly DraftService $draftService,
        private readonly ServiceRecordService $serviceRecordService,
        private readonly GeneratePlantCode $generatePlantCode,
    ) {}

    public function create(array $validated, ?int $userId = null): EloquentCollection
    {
        $employeeType = PlantCodeType::from($validated['status']);

        $appointments = collect($validated['appointments'])->map(function (array $appointment): array {
            $appointmentFrom = Carbon::parse($appointment['appointment_period']['from']);
            $appointmentTo = Carbon::parse($appointment['appointment_period']['to']);
            $separationDate = Carbon::parse($appointment['separation_date']);

            return [
                ...$appointment,
                'from_date' => $appointmentFrom,
                'to_date' => $appointmentTo,
                'previous_to_date' => $separationDate->copy()->subDay(),
                'separation_date' => $separationDate,
                'separation_cause' => $appointment['separation_cause'] ?? '',
            ];
        });

        $employeeControlNo = $appointments->pluck('control_no')->unique()->values();

        [$fundName, $officeName, $divisionName, $sectionName, $designationMap] = $this->resolveReferenceLabels(
            $validated,
            $appointments,
        );

        $newPlantCode = DB::transaction(function () use (
            $validated,
            $userId,
            $appointments,
            $employeeControlNo,
            $employeeType,
            $fundName,
            $officeName,
            $divisionName,
            $sectionName,
            $designationMap,
        ): string { 
            $this->checkValidAppointmentPeriod($appointments);

            $statusCode = $employeeType->statusCode();
            $statusName = $employeeType->value;

            $newPlantCode = ($this->generatePlantCode)(
                $validated['office_code'],
                $validated['division_code'],
                $validated['section_code'],
                $validated['date_issued'],
                $employeeType,
                [
                    'office' => $officeName,
                    'division' => $divisionName,
                    'section' => $sectionName,
                    'fund_code' => $validated['fund_code'],
                    'funds' => $fundName,
                    'hrm' => $validated['hrm'],
                    'mayor' => $validated['mayor'],
                    'head1' => $validated['head'] ?? '',
                    'date_prepared' => $validated['date_prepared'],
                ]
            );

            $latestFromDate = $appointments->max('from_date')->format('Y-m-d');

            $previousServicesByControlNo = Service::query()
                ->whereIn('ControlNo', $employeeControlNo)
                ->where('FromDate', '<', $latestFromDate)
                ->orderByDesc('FromDate')
                ->orderByDesc('PMID')
                ->get(['PMID', 'ControlNo', 'FromDate', 'ToDate', 'Status'])
                ->groupBy('ControlNo');

            $serviceRowsToInsert = [];
            $previousUpdatesByGroup = [];
            $natureOfAppointment = trim((string) ($validated['nature_of_appointment'] ?? ''));

            foreach ($appointments as $appointment) {
                $priorServices = $previousServicesByControlNo->get($appointment['control_no'])
                    ?->filter(fn(Service $record) => $record->FromDate !== null && $record->FromDate->lt($appointment['from_date']));
                $previousService = $priorServices?->first();

                if ($previousService) {
                    $groupKey = "{$appointment['previous_to_date']}|{$appointment['separation_date']}|{$appointment['separation_cause']}";
                    $previousUpdatesByGroup[$groupKey]['values'] ??= [
                        'ToDate' => $appointment['previous_to_date'],
                        'SepDate' => $appointment['separation_date'],
                        'SepCause' => $appointment['separation_cause'],
                    ];
                    $previousUpdatesByGroup[$groupKey]['ids'][] = $previousService->PMID;
                }

                $serviceRowsToInsert[] = [
                    'ControlNo' => $appointment['control_no'],
                    'FromDate' => $appointment['from_date'],
                    'ToDate' => $appointment['to_date'],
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
                    'SepDate' => '',
                    'SepCause' => '',
                    'AppCode' => 1,
                    'DivCode' => $validated['division_code'],
                    'Divisions' => $divisionName,
                    'SecCode' => $validated['section_code'],
                    'Sections' => $sectionName,
                    'PlantCode' => $newPlantCode,
                    'Renew' => $this->resolveRenewValue(
                        $employeeType,
                        $natureOfAppointment,
                        $priorServices,
                    ),
                    'Grades' => $appointment['salary_grade'],
                    'Steps' => $appointment['step'],
                    'Charges' => $this->resolveChargesValue($employeeType, $validated['charge'] ?? null),
                ];
            }

            foreach ($previousUpdatesByGroup as $group) {
                Service::whereIn('PMID', $group['ids'])->update($group['values']);
            }

            $this->serviceRecordService->createBulkServiceRecords($serviceRowsToInsert);

            if (! empty($validated['draft_id'])) {
                $this->draftService->deleteIfExists(
                    DraftModule::Appointments,
                    (int) $validated['draft_id'],
                    $userId,
                );
            }

            return $newPlantCode;
        });

        return $employeeType->modelClass()::query()
            ->with([
                'services' => fn($q) => $q->forCharge($validated['charge'] ?? null),
                'departmentHead:office,full_name,designation',
            ])
            ->where('PlantCode', $newPlantCode)
            ->get();
    }

    public function checkValidAppointmentPeriod(
        Collection $appointments,
        ?PlantCodeType $excludedType = null,
        ?string $excludedPlantCode = null,
        string $errorKey = 'appointments',
    ): void {
        foreach ($appointments->chunk(200) as $chunk) {
            $conflictingControlNo = Service::query()
                ->whereIn('ControlNo', $chunk->pluck('control_no')->unique()->values())
                ->when($excludedType !== null && $excludedPlantCode !== null, function ($query) use ($excludedType, $excludedPlantCode): void {
                    $query->where(function ($q) use ($excludedType, $excludedPlantCode): void {
                        $q->whereNull('PlantCode')
                            ->orWhere('PlantCode', '!=', $excludedPlantCode)
                            ->orWhereNull('Status')
                            ->orWhere('Status', '!=', $excludedType->value);
                    });
                })
                ->where(function ($query) use ($chunk): void {
                    foreach ($chunk as $appointment) {
                        $newFrom = $appointment['from_date']->format('Y-m-d');
                        $newTo = $appointment['to_date']->format('Y-m-d');

                        $query->orWhere(function ($q) use ($appointment, $newFrom, $newTo): void {
                            $q->where('ControlNo', $appointment['control_no'])
                                ->when(! empty($appointment['prior_pmid']), function ($priorQuery) use ($appointment, $newFrom): void {
                                    $priorQuery->where(fn($prior) => $prior
                                        ->where('PMID', '!=', (int) $appointment['prior_pmid'])
                                        ->orWhere('FromDate', '>=', $newFrom));
                                })
                                ->where(function ($dateQuery) use ($newFrom, $newTo): void {
                                    $dateQuery
                                        ->where(fn($sub) => $sub
                                            ->where('FromDate', '<=', $newTo)
                                            ->where('ToDate', '>=', $newTo))
                                        ->orWhere(fn($sub) => $sub
                                            ->where('FromDate', '<=', $newFrom)
                                            ->where('ToDate', '>=', $newFrom))
                                        ->orWhereBetween('FromDate', [$newFrom, $newTo]);
                                });
                        });
                    }
                })
                ->lockForUpdate()
                ->value('ControlNo');

            if ($conflictingControlNo !== null) {
                throw ValidationException::withMessages([
                    $errorKey => ["Employee {$conflictingControlNo} already had an appointment within the specified period."],
                ]);
            }
        }
    }

    public function resolveReferenceLabels(array $validated, Collection $appointments): array
    {
        $fundName = Fund::where('Codes', $validated['fund_code'])->value('Descriptions');
        $officeName = Office::where('Codes', $validated['office_code'])->value('Descriptions');
        $divisionName = Division::where('Codes', $validated['division_code'])->value('Descriptions');
        $sectionName = Section::where('Codes', $validated['section_code'])->value('Descriptions');
        $designationMap = Designation::whereIn('Descriptions', $appointments->pluck('designation')->unique()->values())
            ->pluck('Codes', 'Descriptions');

        $errors = [];

        if ($fundName === null) {
            $errors['fund_code'] = ['Fund not found.'];
        }

        if ($officeName === null) {
            $errors['office_code'] = ['Office not found.'];
        }

        if ($divisionName === null) {
            $errors['division_code'] = ['Division not found.'];
        }

        if ($sectionName === null) {
            $errors['section_code'] = ['Section not found.'];
        }

        foreach ($appointments as $index => $appointment) {
            if (! $designationMap->has($appointment['designation'])) {
                $errors["appointments.{$index}.designation"] = ["Designation '{$appointment['designation']}' not found."];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [$fundName, $officeName, $divisionName, $sectionName, $designationMap];
    }

    public function resolveRenewValue(
        PlantCodeType $employeeType,
        string $natureOfAppointment,
        ?Collection $priorServices,
    ): string {
        if ($employeeType !== PlantCodeType::Contractual) {
            return $natureOfAppointment !== '' ? $natureOfAppointment : 'ORIGINAL';
        }

        $priorContractual = $priorServices?->first(
            fn(Service $record) => strtoupper(trim((string) $record->Status)) === PlantCodeType::Contractual->value
        );

        if (! $priorContractual) {
            return 'NEW';
        }

        $from = $priorContractual->FromDate?->format('m/d/Y') ?? '';
        $to = $priorContractual->ToDate?->format('m/d/Y') ?? '';

        return "{$from} - {$to}";
    }

    public function resolveChargesValue(PlantCodeType $employeeType, ?string $charges): string
    {
        if (filled($charges)) {
            return $charges;
        }

        return $employeeType === PlantCodeType::Casual ? 'GENERAL FUND' : '';
    }
}
