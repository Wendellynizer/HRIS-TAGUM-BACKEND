<?php

namespace App\Http\Controllers;

use App\Actions\GeneratePlantCode;
use App\Enums\DraftModule;
use App\Enums\PlantCodeType;
use App\Models\ActiveEmployee;
use App\Models\Division;
use App\Models\Draft;
use App\Models\Office;
use App\Models\Section;
use App\Models\Service;
use App\Models\SignatoryMayor;
use App\Services\Drafts\DraftService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RenewalController extends Controller
{
    public function __construct(
        protected DraftService $draftService,
    ) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'office_code' => ['required', 'string'],
            'division_code' => ['required', 'string'],
            'section_code' => ['required', 'string'],
            'status' => ['required', Rule::enum(PlantCodeType::class)],
            'charges' => ['required_unless:status,CASUAL', 'string'],
            'appointment_from' => ['nullable', 'date'],
            'appointment_to' => ['nullable', 'date', 'after_or_equal:appointment_from'],
        ]);

        $appointmentFrom = $validated['appointment_from'];
        $appointmentTo = $validated['appointment_to'];

        $office = Office::where('Codes', $validated['office_code'])->value('Descriptions') ?? $validated['office_code'];
        $division = Division::where('Codes', $validated['division_code'])->value('Descriptions') ?? $validated['division_code'];
        $section = Section::where('Codes', $validated['section_code'])->value('Descriptions') ?? $validated['section_code'];

        $query = ActiveEmployee::query()
            ->select([
                'ControlNo',
                'Name3',
                'Office',
                'Designation',
                'FromDate',
                'ToDate',
            ])
            ->where('Office', $office)
            ->where('Divisions', $division)
            ->where('Sections', $section)
            ->where('Status', $validated['status']);

        if (!empty($validated['charges'])) {
            $query->where('Charges', $validated['charges']);
        }

        if (!empty($appointmentFrom) && !empty($appointmentTo)) {
            $query->whereHas('services', function ($q) use ($appointmentFrom, $appointmentTo) {
                $q->where('FromDate', '<=', $appointmentTo)
                    ->where('ToDate', '>=', $appointmentFrom);
            })->whereDoesntHave('services', function ($q) use ($appointmentTo) {
                $q->where('FromDate', '>', $appointmentTo);
            });
        }

        $employees = $query->get()->map(function (ActiveEmployee $employee) {
            return [
                'control_no' => $employee->ControlNo,
                'fullname' => $employee->Name3,
                'office' => $employee->Office,
                'designation' => $employee->Designation,
                'date_from' => $employee->FromDate?->format('m/d/y'),
                'date_to' => $employee->ToDate?->format('m/d/y'),
            ];
        });

        return response()->json([
            'data' => $employees,
        ]);
    }

    public function renew(Request $request, GeneratePlantCode $generatePlantCode)
    {
        $validated = $request->validate([
            'draft_id' => [
                'nullable',
                'integer',
                Draft::existsForModuleAndUser(DraftModule::Renewal, $request->user()?->id),
            ],

            'status' => ['required', Rule::enum(PlantCodeType::class)],
            'charge' => ['nullable', 'string'],
            'fund_code' => ['required', 'string'],
            'head' => ['required', 'string'],
            'hrm' => ['required', 'string'],

            'office_code' => ['required', 'string'],
            'division_code' => ['required', 'string'],
            'section_code' => ['required', 'string'],

            'date_prepared' => ['required', 'date'],
            'date_issued' => ['required', 'date'],
            'new_appointment_from' => ['required', 'date'],
            'new_appointment_to' => ['required', 'date', 'after_or_equal:new_appointment_from'],

            'control_no' => ['required', 'array', 'min:1'],
            'control_no.*' => ['required', 'string'],
        ]);

        $controlNos = collect($validated['control_no'])->filter()->values();
        $targetFrom = $validated['new_appointment_from'];

        // Prevent duplicate renewals: throw if employee has existing/future service records beyond or at target start
        $existingFutureRecords = Service::query()
            ->whereIn('ControlNo', $controlNos)
            ->where('FromDate', '>=', $targetFrom)
            ->pluck('ControlNo')
            ->unique();

        if ($existingFutureRecords->isNotEmpty()) {
            throw ValidationException::withMessages([
                'control_no' => [
                    'The following employees already have existing or future appointments: ' . $existingFutureRecords->implode(', '),
                ],
            ]);
        }

        $records = DB::transaction(function () use ($validated, $generatePlantCode, $controlNos, $targetFrom) {
            $mayor = SignatoryMayor::getSignatoryMayorName();
            $newPlantCode = $generatePlantCode(
                $validated['office_code'],
                $validated['division_code'],
                $validated['section_code'],
                $validated['date_issued'],
                $validated['status'],
                [
                    'fund' => $validated['fund_code'],
                    'head' => $validated['head'],
                    'hrm' => $validated['hrm'] ?? ' ',
                    'mayor' => $mayor ?? '',
                    'date_prepared' => $validated['date_prepared'],
                ]
            );

            $employees = ActiveEmployee::with(['services' => function ($q) use ($targetFrom) {
                $q->where('FromDate', '<', $targetFrom)
                    ->orderByDesc('FromDate')
                    ->orderByDesc('PMID');
            }])
                ->whereIn('ControlNo', $controlNos)
                ->get();

            $records = [];
            foreach ($employees as $employee) {
                $sourceService = $employee->services->first();

                if (! $sourceService) {
                    throw ValidationException::withMessages([
                        'control_no' => ["No previous service record found to renew for employee {$employee->ControlNo}."],
                    ]);
                }

                $attrs = $sourceService->getRawOriginal();
                unset($attrs['PMID']);

                $from = $sourceService->FromDate ? Carbon::parse($sourceService->FromDate)->format('m/d/Y') : '';
                $to = $sourceService->ToDate ? Carbon::parse($sourceService->ToDate)->format('m/d/Y') : '';

                $attrs['FromDate'] = $validated['new_appointment_from'];
                $attrs['ToDate'] = $validated['new_appointment_to'];
                $attrs['Charges'] = $validated['status'] === PlantCodeType::Casual->value
                    ? ''
                    : ($validated['charge'] ?? $attrs['Charges']);
                $attrs['SepDate'] = '';
                $attrs['SepCause'] = '';
                $attrs['PlantCode'] = $newPlantCode;
                $attrs['Renew'] = "{$from} - {$to}";

                $records[] = $attrs;
            }

            if (! empty($records)) {
                Service::insert($records);
            }

            if (! empty($validated['draft_id'])) {
                $this->draftService->deleteIfExists(
                    DraftModule::Renewal,
                    (int) $validated['draft_id'],
                    $request->user()?->id,
                );
            }

            return $records;
        });

        // TODO: log the activity 

        return response()->json([
            'message' => 'Employees renewed successfully.',
            'count' => count($records),
        ]);
    }

    public function getExpiringCountByStatus()
    {
        $types = array_column(PlantCodeType::cases(), 'value');

        $counts = Service::query()
            ->expiringWithinMonths(2)
            ->selectRaw('UPPER(TRIM(Status)) as status, COUNT(ControlNo) as total')
            ->groupByRaw('UPPER(TRIM(Status))')
            ->pluck('total', 'status');

        $data = collect($types)->mapWithKeys(fn(string $type) => [
            strtolower($type) => (int) $counts->get($type, 0),
        ]);

        return response()->json([
            'data' => $data->put('total', $data->sum()),
        ]);
    }

    public function getExpiringEmployeesByStatus(Request $request)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(PlantCodeType::class)],
        ]);

        $status = PlantCodeType::from($validated['status']);

        $employees = ActiveEmployee::query()
            ->select([
                'ControlNo',
                'Name3',
                'Office',
                'Designation',
                'FromDate',
                'ToDate',
                'Status',
            ])
            ->whereHas('services', fn($query) => $query->expiringWithinMonths(2, $status))
            ->get()
            ->map(function (ActiveEmployee $employee) {
                return [
                    'control_no' => $employee->ControlNo,
                    'fullname' => $employee->Name3,
                    'office' => $employee->Office,
                    'designation' => $employee->Designation,
                    'date_from' => $employee->FromDate?->format('m/d/y'),
                    'date_to' => $employee->ToDate?->format('m/d/y'),
                    'status' => $employee->Status,
                ];
            });

        return response()->json([
            'data' => $employees,
        ]);
    }
}
