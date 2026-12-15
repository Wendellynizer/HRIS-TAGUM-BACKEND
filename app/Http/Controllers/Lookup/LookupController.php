<?php

namespace App\Http\Controllers\Lookup;

use App\Enums\PlantCodeType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Lookups\DesignationResource;
use App\Http\Resources\Lookups\DivisionResource;
use App\Http\Resources\Lookups\EmployeeStatusResource;
use App\Http\Resources\Lookups\OfficeResource;
use App\Http\Resources\Lookups\SectionResource;
use App\Models\Branch;
use App\Models\CivilService;
use App\Models\Designation;
use App\Models\Division;
use App\Models\DocumentCategory;
use App\Models\Education;
use App\Models\EmployeeStatus;
use App\Models\Fund;
use App\Models\Office;
use App\Models\PlantCodeItem\ContractualPlantCode;
use App\Models\PlantCodeItem\HonorariumPlantCode;
use App\Models\Salary;
use App\Models\SalarySchedule;
use App\Models\Section;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LookupController extends Controller
{
    private const EXCLUDED_SEPCAUSE = [
        '`RESIGNATION',
        '9/8/2024',
        'PROMTED',
        'REAPPOINMENT',
        'SEPARATED DUE TO RE-ORG',

        // "TRANSFERRED TO PROVINCE OF DAVAO DE ORO",
        // "TRANSFFERED TO PROVINCE OF DAVAO DEL NORTE"
    ];

    public function branches(): JsonResponse
    {
        $branches = Branch::query()
            ->select(['PMID as id', 'Codes as code', 'Descriptions as description'])
            ->orderBy('Descriptions')
            ->get();

        return response()->json($branches);
    }

    public function civilServices(): JsonResponse
    {
        $civilServices = CivilService::query()
            ->select(['PMID as id', 'Codes as code', 'Descriptions as description'])
            ->get();

        return response()->json($civilServices);
    }

    public function educations(): JsonResponse
    {
        $educations = Education::query()
            ->select(['PMID as id', 'Codes as code', 'Descriptions as description'])
            // ->orderBy('Descriptions')
            ->get();

        return response()->json($educations);
    }


    public function offices(Request $request): JsonResponse
    {
        $validated = $request->validate($this->serviceFilterRules());
        $hasFilter = $this->hasServiceFilters($validated);

        $offices = Office::query()
            ->when($hasFilter, function ($query) use ($validated) {
                $serviceOffices = Service::query()
                    ->whereNotNull('Office')
                    ->tap(fn($q) => $this->applyServiceFilters($q, $validated))
                    ->select('Office')
                    ->distinct();

                $query->whereIn('Descriptions', $serviceOffices);
            })
            ->with([
                'divisions' => function ($query) use ($hasFilter, $validated) {
                    $query->when($hasFilter, function ($q) use ($validated) {
                        $q->whereExists(function ($sub) use ($validated) {
                            $sub->selectRaw(1)
                                ->from('xService')
                                ->join('yOffice', 'yOffice.Descriptions', '=', 'xService.Office')
                                ->whereColumn('yOffice.Codes', 'yDivision.OffCodes')
                                ->whereNotNull('xService.Divisions')
                                ->whereColumn('xService.Divisions', 'yDivision.Descriptions')
                                ->tap(fn($sq) => $this->applyServiceFilters($sq, $validated));
                        });
                    })->orderBy('Descriptions');
                },
            ])
            ->orderBy('Descriptions')
            ->get();


        return response()->json(OfficeResource::collection($offices));
    }

    /**
     * lookups.divisions.
     *
     * @response array{id: int, office_code: string, code: string, description: string, abbr: string}[]
     */
    public function divisions(): JsonResponse
    {
        $divisions = Division::query()
            ->orderBy('Descriptions')
            ->get();

        return response()->json(DivisionResource::collection($divisions));
    }

    /**
     * lookups.sections.
     *
     * @response array{id: int, office_code: string, division_code: string, code: string, description: string, abbr: string}[]
     */
    public function sections(Request $request): JsonResponse
    {
        $validated = $request->validate([
            ...$this->serviceFilterRules(requireStatus: false),
            'office_code' => ['nullable', 'string'],
            'division_code' => ['nullable', 'string'],
            'office' => ['nullable', 'string'],
            'division' => ['nullable', 'string'],
        ]);

        $officeCode = $validated['office_code'] ?? '';
        $divisionCode = $validated['division_code'] ?? '';
        $hasFilter = $this->hasServiceFilters($validated);

        $officeName = filled($validated['office'] ?? null)
            ? $validated['office']
            : (filled($officeCode) ? Office::where('Codes', $officeCode)->value('Descriptions') : null);

        $divisionName = filled($validated['division'] ?? null)
            ? $validated['division']
            : (filled($officeCode) && filled($divisionCode)
                ? Division::where('OffCodes', $officeCode)->where('Codes', $divisionCode)->value('Descriptions')
                : null);

        if ($hasFilter) {
            if ((filled($officeCode) && ! filled($officeName)) || (filled($divisionCode) && ! filled($divisionName))) {
                return response()->json([]);
            }

            $sections = Service::query()
                ->select([
                    'SecCode as section_code',
                    'Sections as description',
                ])
                ->whereNotNull('Sections')
                ->where('Sections', '!=', '')
                ->when(filled($officeName), fn($q) => $q->where('Office', $officeName))
                ->when(filled($divisionName), fn($q) => $q->where('Divisions', $divisionName))
                ->tap(fn($q) => $this->applyServiceFilters($q, $validated))
                ->distinct()
                ->orderBy('Sections')
                ->get()
                ->map(fn($row) => [
                    'office_code' => $officeCode ?: null,
                    'office_name' => $officeName,
                    'division_code' => $divisionCode ?: null,
                    'division_name' => $divisionName,
                    'section_code' => $row->section_code,
                    'description' => $row->description,
                ]);

            return response()->json($sections);
        }

        $sections = Section::query()
            ->when(filled($officeCode), function ($query) use ($officeCode, $divisionCode) {
                return $query
                    ->where('OffCodes', $officeCode)
                    ->where('DivCodes', $divisionCode);
            })
            ->orderBy('Descriptions')
            ->get();

        return response()->json(SectionResource::collection($sections));
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function serviceFilterRules(bool $requireStatus = true): array
    {
        $statusPrefix = $requireStatus ? ['status'] : [];

        return [
            'status' => array_values(array_filter([
                'nullable',
                $requireStatus ? 'required_with:charge,appointment_from,appointment_to' : null,
                'in:CONTRACTUAL,HONORARIUM,CASUAL',
            ])),
            'charge' => [
                'exclude_if:status,CASUAL',
                'nullable',
                'required_with:' . implode(',', [...$statusPrefix, 'appointment_from', 'appointment_to']),
                'string',
            ],
            'appointment_from' => [
                'nullable',
                'required_with:' . implode(',', [...$statusPrefix, 'charge', 'appointment_to']),
                'date',
            ],
            'appointment_to' => [
                'nullable',
                'required_with:' . implode(',', [...$statusPrefix, 'charge', 'appointment_from']),
                'date',
                'after_or_equal:appointment_from',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $validated
     */
    private function hasServiceFilters(array $validated): bool
    {
        return filled($validated['status'] ?? null)
            || filled($validated['charge'] ?? null)
            || filled($validated['appointment_from'] ?? null)
            || filled($validated['appointment_to'] ?? null);
    }

    /**
     * @param array<string, mixed> $validated
     */
    private function applyServiceFilters($query, array $validated): void
    {
        $status = $validated['status'] ?? null;
        $charge = $validated['charge'] ?? null;
        $appointmentFrom = $validated['appointment_from'] ?? null;
        $appointmentTo = $validated['appointment_to'] ?? null;

        $query->when(filled($status), fn($q) => $q->where('xService.Status', $status))
            ->when(filled($charge), fn($q) => $q->where('xService.Charges', $charge))
            ->when(filled($appointmentFrom), fn($q) => $q->where('xService.FromDate', '>=', $appointmentFrom))
            ->when(filled($appointmentTo), fn($q) => $q->where('xService.ToDate', '<=', $appointmentTo));
    }

    /**
     * lookups.employee-statuses.
     *
     * @response array{
     *      id: int,
     *      code: string,
     *      description: string,
     *      designations: array{
     *          id: int,
     *          code: string,
     *          description: string,
     *          grade: string
     *      }
     * }
     */
    public function employeeStatuses(): JsonResponse
    {
        $employeeStatuses = EmployeeStatus::query()
            ->with(['designations'])
            ->orderBy('Descriptions')
            ->get();

        return response()->json(EmployeeStatusResource::collection($employeeStatuses));
    }

    /**
     * lookups.designations.
     *
     * @response array{id: int, code: string, description: string, grade: string}[]
     */
    public function designations(): JsonResponse
    {
        $designations = Designation::query()
            ->orderBy('Descriptions')
            ->get();

        return response()->json(DesignationResource::collection($designations));
    }

    /**
     * lookups.salaray-schedules.
     *
     * @response array{id: int, status: string, grade: string, steps: string, salary: float}[]
     */
    public function salarySchedules(): JsonResponse
    {
        $salarySchedules = (new SalarySchedule)->getCurrentSalaraySchedule()
            ->map(fn($item) => [
                'id' => $item->ID,
                'status' => $item->Status,
                'grade' => $item->Grade,
                'steps' => $item->Steps,
                'salary' => (float) $item->Salary,
                'rate' => (float) $item->Salary,
            ]);

        return response()->json($salarySchedules);
    }

    public function salaries(): JsonResponse
    {
        $salaries = Salary::query()
            ->select(['PMID', 'Grade', 'Step', 'Rate'])
            ->orderBy('Grade')
            ->orderBy('Step')
            ->get();

        return response()->json($salaries);
    }

    public function separationCauses(): JsonResponse
    {
        $sepCauses = Service::query()
            ->whereNotNull('SepCause')
            ->where('SepCause', '!=', '')
            ->whereNotIn('SepCause', self::EXCLUDED_SEPCAUSE)
            ->select('SepCause')
            ->distinct()
            ->orderBy('SepCause')
            ->pluck('SepCause')
            ->map(fn($cause) => trim((string) $cause))
            ->unique()
            ->reject(fn($cause) => strtoupper($cause) === 'NONE' || $cause === '')
            ->prepend('NONE')
            ->values();

        return response()->json($sepCauses);
    }

    public function officeAssignments(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(PlantCodeType::class)],
        ]);

        $status = isset($validated['status'])
            ? PlantCodeType::from($validated['status'])
            : null;

        if ($status === PlantCodeType::Casual) {
            return response()->json([]);
        }

        $query = match ($status) {
            PlantCodeType::Contractual => $this->headingQuery(ContractualPlantCode::class)->distinct(),
            PlantCodeType::Honorarium => $this->headingQuery(HonorariumPlantCode::class)->distinct(),
            null => $this->headingQuery(ContractualPlantCode::class)
                ->union($this->headingQuery(HonorariumPlantCode::class)),
        };

        $headings = $query
            ->orderBy('Heading')
            ->pluck('Heading')
            ->map(fn($heading) => trim((string) $heading))
            ->filter(fn($heading) => $heading !== '')
            ->unique()
            ->sort(SORT_STRING | SORT_FLAG_CASE)
            ->values();

        return response()->json($headings);
    }

    /**
     * @param class-string<ContractualPlantCode|HonorariumPlantCode> $modelClass
     */
    private function headingQuery(string $modelClass): Builder
    {
        return $modelClass::query()
            ->select('Heading')
            ->whereNotNull('Heading')
            ->where('Heading', '!=', '');
    }

    public function funds(): JsonResponse
    {
        $funds = Fund::query()
            ->select(['PMID as id', 'Codes as code', 'Descriptions as description'])
            ->orderBy('Descriptions')
            ->get();

        return response()->json($funds);
    }

    public function contractualCharges(Request $request): JsonResponse
    {
        $charges = $this->filteredChargesQuery($request)
            ->whereIn('Status', ['JOB ORDER', 'CONTRACTUAL'])
            ->where('Charges', '!=', '')
            ->pluck('Charges');

        return response()->json($charges);
    }

    public function honorariumCharges(Request $request): JsonResponse
    {
        $charges = $this->filteredChargesQuery($request)
            ->where(function ($q) {
                $q->where('Charges', 'like', 'HON%')
                    ->orWhere('Charges', 'like', 'HMO%');
            })
            ->pluck('Charges')
            ->prepend('0');

        return response()->json($charges);
    }

    public function documentCategories(): JsonResponse
    {
        $categories = DocumentCategory::query()
            ->where('is_active', true)
            ->select(['id', 'key_name', 'name'])
            ->orderBy('name')
            ->get();

        return response()->json($categories);
    }

    private function filteredChargesQuery(Request $request)
    {
        $validated = $request->validate([
            'appointment_from' => ['nullable', 'date'],
            'appointment_to' => ['nullable', 'date'],
        ]);

        return Service::query()
            ->when(
                filled($validated['appointment_from'] ?? null),
                fn($query) => $query->where('FromDate', '>=', $validated['appointment_from'])
            )
            ->when(
                filled($validated['appointment_to'] ?? null),
                fn($query) => $query->where('ToDate', '<=', $validated['appointment_to'])
            )
            ->whereNotNull('Charges')
            ->select('Charges')
            ->distinct()
            ->orderBy('Charges');
    }
}
