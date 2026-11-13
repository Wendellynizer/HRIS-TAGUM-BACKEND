<?php

namespace App\Http\Controllers;

use App\Enums\DraftModule;
use App\Enums\PlantCodeType;
use App\Http\Requests\Appointment\StoreAppointmentRequest;
use App\Models\Designation;
use App\Models\Fund;
use App\Models\Service;
use App\Services\DraftService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function __construct(
        protected DraftService $draftService,
    ) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(PlantCodeType::class)],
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
            ->get();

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

    //! NOTE: NOT FINAL
    public function create(StoreAppointmentRequest $request)
    {
        /* plantcode format:
            {officeCode}-{divisionCode}-{sectionCode}-{dateProcessed}-{001}
            end digit increments depending on how many is processed on the same day.
        */
        $validated = $request->validated();

        $type = PlantCodeType::from($validated['status']);
        $codes = $this->resolvePlacementCodes(
            $validated['office'],
            $validated['division'],
            $validated['section'],
        );

        $plantCode = $this->generatePlantCode(
            $type,
            $validated['date_issued'],
            $codes,
        );

        $fundCode = Fund::where('Descriptions', $validated['fund'])->value('Codes') ?? '';

        DB::transaction(function () use ($validated, $type, $codes, $plantCode, $fundCode) {
            //* create parent plant code record
            $plantCodeData = [
                'PlantCode' => $plantCode,
                'OffCode' => $codes->office_code,
                'Office' => $validated['office'],
                'DivCode' => $codes->division_code,
                'Divisions' => $validated['division'],
                'SecCode' => $codes->section_code,
                'Sections' => $validated['section'],
                'FundCode' => $fundCode,
                'Funds' => $validated['fund'],
                'HRM' => $validated['hrm'],
                'Mayor' => $validated['mayor'],
                'Head1' => $validated['head'] ?? '',
                'Head2' => '',
                'DateIssued' => $validated['date_issued'],
                'DateIssued2' => $validated['date_issued'],
                'DatePrepared' => $validated['date_prepared'],
                'Remarks' => '',
            ];

            if ($type !== PlantCodeType::Casual) {
                $plantCodeData['Heading'] = '';
            }

            $type->modelClass()::create($plantCodeData);

            $appointments = collect($validated['appointments']);
            $designationNames = $appointments->pluck('designation')->unique();
            $designationMap = Designation::whereIn('Descriptions', $designationNames)->pluck('Codes', 'Descriptions');

            //* 1 query to prefetch candidate previous records for all control numbers
            $controlNos = $appointments->pluck('control_no')->unique()->values();
            $maxFromDate = $appointments->map(fn($a) => Carbon::parse($a['appointment_period']['from'])->format('Y-m-d'))->max();

            $candidatePreviousRecords = Service::query()
                ->whereIn('ControlNo', $controlNos)
                ->where('FromDate', '<', $maxFromDate)
                ->orderByDesc('FromDate')
                ->orderByDesc('PMID')
                ->get()
                ->groupBy('ControlNo');

            $serviceRowsToInsert = [];

            foreach ($validated['appointments'] as $appointment) {
                $fromDate = Carbon::parse($appointment['appointment_period']['from'])->format('Y-m-d');
                $toDate = Carbon::parse($appointment['appointment_period']['to'])->format('Y-m-d');
                $sepDate = Carbon::parse($appointment['separation_date'])->format('Y-m-d');
                $previousToDate = Carbon::parse($appointment['separation_date'])->subDay()->format('Y-m-d');

                //* update previous services (update ToDate = day before separation_date, SepDate, SepCause)
                $previousService = $candidatePreviousRecords->get($appointment['control_no'])
                    ?->first(fn($record) => $record->FromDate?->format('Y-m-d') < $fromDate);

                if ($previousService) {
                    $previousService->update([
                        'ToDate' => $previousToDate,
                        'SepDate' => $sepDate,
                        'SepCause' => $appointment['separation_cause'],
                    ]);
                }

                //* prepare service record for bulk insert
                $serviceRowsToInsert[] = [
                    'ControlNo' => $appointment['control_no'],
                    'FromDate' => $fromDate,
                    'ToDate' => $toDate,
                    'DesigCode' => $designationMap->get($appointment['designation'], ''),
                    'Designation' => $appointment['designation'],
                    'StatCode' => '',
                    'Status' => $validated['status'],
                    'OffCode' => $codes->office_code,
                    'Office' => $validated['office'],
                    'BranCode' => '00001',
                    'Branch' => 'LGU-TAGUM',
                    'LVRemarks' => '',
                    'RateDay' => $appointment['rate_day'],
                    'RateMon' => $appointment['rate_monthly'],
                    'RateYear' => $appointment['rate_yearly'],
                    'SepDate' => null,
                    'SepCause' => null,
                    'AppCode' => 1,
                    'DivCode' => $codes->division_code,
                    'Divisions' => $validated['division'],
                    'SecCode' => $codes->section_code,
                    'Sections' => $validated['section'],
                    'PlantCode' => $plantCode,
                    'Renew' => '',
                    'Grades' => $appointment['salary_grade'],
                    'Steps' => $appointment['step'],
                    'Charges' => $validated['charge'] ?? null,
                ];
            }

            //* bulk insert new service records in chunks
            foreach (array_chunk($serviceRowsToInsert, 200) as $chunk) {
                Service::insert($chunk);
            }

            if (!empty($validated['draft_id'])) {
                $this->draftService->deleteIfExists(DraftModule::Appointments, (int) $validated['draft_id']);
            }
        });

        $created = $type->modelClass()::query()
            ->with([
                'services' => fn($q) => $q->forCharge($validated['charge'] ?? null),
                'departmentHead:office,full_name,designation',
            ])
            ->where('PlantCode', $plantCode)
            ->get();

        $resourceClass = $type->resourceClass();

        return $resourceClass::collection($created);
    }

    private function generatePlantCode(PlantCodeType $type, string $dateIssued, object $codes): string
    {
        //* format the plantCode
        $formattedDate = Carbon::parse($dateIssued)->format('m/d/Y');
        $base = "{$codes->office_code}-{$codes->division_code}-{$codes->section_code}-{$formattedDate}-";

        $latest = $type->modelClass()::query()
            ->where('PlantCode', 'like', "{$base}%")
            ->orderByDesc('PlantCode')
            ->value('PlantCode');

        $nextNumber = $latest
            ? ((int) substr($latest, strrpos($latest, '-') + 1)) + 1
            : 1;

        $suffix = str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

        return "{$base}{$suffix}";
    }

    private function resolvePlacementCodes(string $office, string $division, string $section): object
    {
        // ! TODO: CHANGE THIS MIGRATING TO PRODUCTION
        $codes = DB::connection('prod_db')
            ->table('yOffice as o')
            ->leftJoin('yDivision as d', function ($join) use ($division) {
                $join->on('d.OffCodes', '=', 'o.Codes')
                    ->where(fn($q) => $q->where('d.Codes', $division)->orWhere('d.Descriptions', $division));
            })
            ->leftJoin('ySection as s', function ($join) use ($section) {
                $join->on('s.OffCodes', '=', 'o.Codes')
                    ->on('s.DivCodes', '=', 'd.Codes')
                    ->where(fn($q) => $q->where('s.Codes', $section)->orWhere('s.Descriptions', $section));
            })
            ->where(fn($q) => $q->where('o.Codes', $office)->orWhere('o.Descriptions', $office))
            ->orderByDesc('o.Active')
            ->select([
                'o.Codes as office_code',
                'd.Codes as division_code',
                's.Codes as section_code',
            ])
            ->first();

        //* check if office, division, and section exists
        if (! $codes?->office_code) {
            throw ValidationException::withMessages(['office' => ['Office not found.']]);
        }

        if (! $codes->division_code) {
            throw ValidationException::withMessages(['division' => ['Division not found.']]);
        }

        if (! $codes->section_code) {
            throw ValidationException::withMessages(['section' => ['Section not found.']]);
        }

        return $codes;
    }
}
