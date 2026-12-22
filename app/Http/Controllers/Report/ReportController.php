<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\PersonalInfo;
use App\Models\PlantCodeItem\ContractualPlantCode;
use App\Models\PlantCodeItem\HonorariumPlantCode;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * Return unified report schema categories, column definitions, and default columns.
     */
    public function schema(): JsonResponse
    {
        $defaultColumns = [
            'id',
            'control_no',
            'name1',
            'designation',
            'status',
            'office',
            'rate_mon',
        ];

        $categories = [
            [
                'id' => 'identity',
                'label' => 'Personal Information',
                'columns' => [
                    ['key' => 'id', 'label' => 'ID', 'type' => 'number'],
                    ['key' => 'control_no', 'label' => 'Control No.', 'type' => 'string'],
                    ['key' => 'name1', 'label' => 'Name', 'type' => 'string'],
                    ['key' => 'name2', 'label' => 'Name', 'type' => 'string'],
                    ['key' => 'name3', 'label' => 'Name', 'type' => 'string'],
                    ['key' => 'name4', 'label' => 'Name', 'type' => 'string'],
                    ['key' => 'surname', 'label' => 'Surname', 'type' => 'string'],
                    ['key' => 'firstname', 'label' => 'First Name', 'type' => 'string'],
                    ['key' => 'middlename', 'label' => 'Middle Name', 'type' => 'string'],
                    ['key' => 'sex', 'label' => 'Sex', 'type' => 'string'],
                    ['key' => 'civil_status', 'label' => 'Civil Status', 'type' => 'string'],
                    ['key' => 'birth_date', 'label' => 'Date of Birth (DD/MM/YYYY)', 'type' => 'date'],
                    ['key' => 'birth_place', 'label' => 'Birth Place', 'type' => 'string'],
                    ['key' => 'citizenship', 'label' => 'Citizenship', 'type' => 'string'],
                    ['key' => 'religion', 'label' => 'Religion', 'type' => 'string'],
                    ['key' => 'blood_type', 'label' => 'Blood Type', 'type' => 'string'],
                    ['key' => 'height', 'label' => 'Height (m)', 'type' => 'number'],
                    ['key' => 'weight', 'label' => 'Weight (kg)', 'type' => 'number'],
                ],
            ],
            [
                'id' => 'service_record',
                'label' => 'Service Record',
                'columns' => [
                    ['key' => 'designation', 'label' => 'Designation', 'type' => 'string'],
                    ['key' => 'status', 'label' => 'Employment Status', 'type' => 'string'],
                    ['key' => 'office', 'label' => 'Office', 'type' => 'string'],
                    ['key' => 'division', 'label' => 'Division', 'type' => 'string'],
                    ['key' => 'section', 'label' => 'Section', 'type' => 'string'],
                    ['key' => 'branch', 'label' => 'Branch', 'type' => 'string'],
                    ['key' => 'office_assignment', 'label' => 'Office Assignment', 'type' => 'string'],
                    ['key' => 'charges', 'label' => 'Charges', 'type' => 'string'],
                    ['key' => 'from_date', 'label' => 'Appointment / From Date', 'type' => 'date'],
                    ['key' => 'to_date', 'label' => 'To Date', 'type' => 'date'],
                    ['key' => 'rate_mon', 'label' => 'Monthly Salary', 'type' => 'currency'],
                    ['key' => 'rate_day', 'label' => 'Daily Rate', 'type' => 'currency'],
                    ['key' => 'rate_year', 'label' => 'Annual Salary', 'type' => 'currency'],
                    ['key' => 'grades', 'label' => 'Salary Grade', 'type' => 'string'],
                    ['key' => 'steps', 'label' => 'Step Increment', 'type' => 'string'],
                    ['key' => 'sep_date', 'label' => 'Separation Date', 'type' => 'date'],
                    ['key' => 'sep_cause', 'label' => 'Separation Cause', 'type' => 'string'],
                    ['key' => 'lv_remarks', 'label' => 'Leave / Record Remarks', 'type' => 'string'],
                ],
            ],
            [
                'id' => 'statutory',
                'label' => "Gov't IDs",
                'columns' => [
                    ['key' => 'tin_no', 'label' => 'TIN No.', 'type' => 'string'],
                    ['key' => 'gsis_no', 'label' => 'GSIS No.', 'type' => 'string'],
                    ['key' => 'pagibig_no', 'label' => 'PAG-IBIG No.', 'type' => 'string'],
                    ['key' => 'sss_no', 'label' => 'SSS No.', 'type' => 'string'],
                    ['key' => 'phealth_no', 'label' => 'PhilHealth No.', 'type' => 'string'],
                ],
            ],
            [
                'id' => 'contact',
                'label' => 'Contact & Address',
                'columns' => [
                    ['key' => 'address', 'label' => 'Residential Address', 'type' => 'string'],
                    ['key' => 'tel_no', 'label' => 'Telephone / Mobile', 'type' => 'string'],
                    ['key' => 'email', 'label' => 'Email Address', 'type' => 'string'],
                ],
            ],
        ];

        return response()->json([
            'default_columns' => $defaultColumns,
            'categories' => $categories,
            // Included for compatibility with existing consumers
            'datasets' => [
                [
                    'id' => 'personnel',
                    'label' => 'Personnel Records & History',
                    'description' => 'Comprehensive personnel roster with appointment history, station, and statutory details',
                    'default_columns' => $defaultColumns,
                    'categories' => $categories,
                ],
            ],
        ]);
    }

    /**
     * Query unified dataset rows for preview or full tabular export.
     */
    public function data(Request $request): JsonResponse
    {
        $mode = $request->input('mode', 'preview'); // 'preview' (capped at 50) or 'export' (full matching)

        $query = PersonalInfo::query()
            ->when($request->filled('search'), function (Builder $q) use ($request) {
                $q->search($request->input('search'));
            })
            ->when($request->filled('control_no'), function (Builder $q) use ($request) {
                $q->controlNo($request->input('control_no'));
            })
            ->when($request->filled('sex'), function (Builder $q) use ($request) {
                $q->where('Sex', $request->input('sex'));
            })
            ->when($request->filled('civil_status'), function (Builder $q) use ($request) {
                $q->where('CivilStatus', $request->input('civil_status'));
            })
            ->when($request->filled('office'), function (Builder $q) use ($request) {
                $office = $request->input('office');
                $q->whereHas('latestService', function (Builder $sq) use ($office) {
                    if (is_array($office)) {
                        $sq->whereIn('Office', $office);
                    } else {
                        $sq->where('Office', $office);
                    }
                });
            })
            ->when($request->filled('status'), function (Builder $q) use ($request) {
                $status = $request->input('status');
                $q->whereHas('latestService', function (Builder $sq) use ($status) {
                    if (is_array($status)) {
                        $sq->whereIn('Status', $status);
                    } else {
                        $sq->where('Status', $status);
                    }
                });
            })
            ->when($request->filled('branch'), function (Builder $q) use ($request) {
                $branch = $request->input('branch');
                $q->whereHas('latestService', function (Builder $sq) use ($branch) {
                    $sq->where('Branch', $branch);
                });
            })
            ->when($request->filled('division'), function (Builder $q) use ($request) {
                $division = $request->input('division');
                $q->whereHas('latestService', function (Builder $sq) use ($division) {
                    $sq->where('Divisions', $division);
                });
            })
            ->when($request->filled('date_from'), function (Builder $q) use ($request) {
                $q->whereHas('latestService', function (Builder $sq) use ($request) {
                    $sq->where('FromDate', '>=', $request->input('date_from'));
                });
            })
            ->when($request->filled('date_to'), function (Builder $q) use ($request) {
                $q->whereHas('latestService', function (Builder $sq) use ($request) {
                    $sq->where('ToDate', '<=', $request->input('date_to'));
                });
            })
            ->orderBy('Surname', 'asc')
            ->orderBy('Firstname', 'asc');

        $totalCount = (clone $query)->count();

        if ($mode === 'preview') {
            $records = $query->limit(50)->get();
        } else {
            $records = $query->get();
        }

        // SQL Server limits prepared statements to 2100 bound parameters per query.
        $records->chunk(1000)->each(function ($chunk): void {
            $chunk->load(['latestService', 'personalInfoAdditional']);
        });

        [$contractualHeadings, $honorariumHeadings] = $this->loadOfficeAssignmentMaps($records);

        $rows = $records->values()->map(function (PersonalInfo $emp, int $index) use ($contractualHeadings, $honorariumHeadings) {
            $latest = $emp->latestService;

            return [
                'id' => $index + 1,
                'control_no' => (string) ($emp->ControlNo ?? ''),
                'name1' => (string) $emp->name1,
                'name2' => (string) $emp->name2,
                'name3' => (string) $emp->name3,
                'name4' => (string) $emp->name4,
                'Name1' => (string) $emp->name1,
                'Name2' => (string) $emp->name2,
                'Name3' => (string) $emp->name3,
                'Name4' => (string) $emp->name4,
                'surname' => (string) ($emp->Surname ?? ''),
                'firstname' => (string) ($emp->Firstname ?? ''),
                'middlename' => (string) ($emp->MIddlename ?? ''),
                'sex' => (string) ($emp->Sex ?? ''),
                'civil_status' => (string) ($emp->CivilStatus ?? ''),
                'birth_date' => $emp->BirthDate ? $emp->BirthDate->format('d/m/Y') : '',
                'birth_place' => (string) ($emp->BirthPlace ?? ''),
                'citizenship' => (string) ($emp->Citizenship ?? ''),
                'religion' => (string) ($emp->Religion ?? ''),
                'blood_type' => (string) ($emp->BloodType ?? ''),
                'height' => $emp->Heights !== null && $emp->Heights !== '' ? (float) $emp->Heights : null,
                'weight' => $emp->Weights !== null && $emp->Weights !== '' ? (float) $emp->Weights : null,
                'heights' => $emp->Heights !== null && $emp->Heights !== '' ? (float) $emp->Heights : null,
                'weights' => $emp->Weights !== null && $emp->Weights !== '' ? (float) $emp->Weights : null,

                'designation' => (string) ($latest?->Designation ?? ''),
                'status' => (string) ($latest?->Status ?? ''),
                'office' => (string) ($latest?->Office ?? ''),
                'division' => (string) ($latest?->Divisions ?? ''),
                'section' => (string) ($latest?->Sections ?? ''),
                'branch' => (string) ($latest?->Branch ?? ''),
                'office_assignment' => $this->resolveOfficeAssignment($latest, $contractualHeadings, $honorariumHeadings),
                'charges' => (string) ($latest?->Charges ?? ''),
                'from_date' => $latest?->FromDate ? $latest->FromDate->format('Y-m-d') : '',
                'to_date' => $latest?->ToDate ? $latest->ToDate->format('Y-m-d') : '',
                'rate_mon' => $latest?->RateMon ? (float) $latest->RateMon : 0,
                'rate_day' => $latest?->RateDay ? (float) $latest->RateDay : 0,
                'rate_year' => $latest?->RateYear ? (float) $latest->RateYear : 0,
                'grades' => (string) ($latest?->Grades ?? ''),
                'steps' => (string) ($latest?->Steps ?? ''),

                'sep_date' => $latest?->SepDate ? $latest->SepDate->format('Y-m-d') : '',
                'sep_cause' => (string) ($latest?->SepCause ?? ''),
                'lv_remarks' => (string) ($latest?->LVRemarks ?? ''),

                'tin_no' => (string) ($emp->TINNo ?? ''),
                'gsis_no' => (string) ($emp->GSISNo ?? ''),
                'pagibig_no' => (string) ($emp->PAGIBIGNo ?? ''),
                'sss_no' => (string) ($emp->SSSNo ?? ''),
                'phealth_no' => (string) ($emp->PHEALTHNo ?? ''),

                'address' => (string) ($emp->Address ?? ''),
                'tel_no' => (string) ($emp->TelNo ?? ''),
                'email' => (string) ($emp->personalInfoAdditional?->EmailAdd ?? ''),
            ];
        });

        return response()->json([
            'mode' => $mode,
            'total' => $totalCount,
            'preview_count' => $rows->count(),
            'rows' => $rows,
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, PersonalInfo>  $records
     * @return array{0: array<string, string>, 1: array<string, string>}
     */
    private function loadOfficeAssignmentMaps($records): array
    {
        $contractualCodes = [];
        $honorariumCodes = [];

        foreach ($records as $emp) {
            $latest = $emp->latestService;
            $plantCode = trim((string) ($latest?->PlantCode ?? ''));
            if ($plantCode === '') {
                continue;
            }

            $status = strtoupper(trim((string) ($latest?->Status ?? '')));
            if ($status === 'CONTRACTUAL' || $status === 'JOB ORDER') {
                $contractualCodes[] = $plantCode;
            } elseif ($status === 'HONORARIUM') {
                $honorariumCodes[] = $plantCode;
            }
        }

        return [
            $this->loadPlantCodeHeadings(ContractualPlantCode::class, $contractualCodes),
            $this->loadPlantCodeHeadings(HonorariumPlantCode::class, $honorariumCodes),
        ];
    }

    /**
     * @param  class-string<ContractualPlantCode|HonorariumPlantCode>  $modelClass
     * @param  array<int, string>  $plantCodes
     * @return array<string, string>
     */
    private function loadPlantCodeHeadings(string $modelClass, array $plantCodes): array
    {
        $uniqueCodes = array_values(array_unique($plantCodes));
        if ($uniqueCodes === []) {
            return [];
        }

        $headings = [];

        foreach (array_chunk($uniqueCodes, 1000) as $chunk) {
            $rows = $modelClass::query()
                ->whereIn('PlantCode', $chunk)
                ->get(['PlantCode', 'Heading']);

            foreach ($rows as $row) {
                $code = trim((string) ($row->PlantCode ?? ''));
                $heading = trim((string) ($row->Heading ?? ''));
                if ($code !== '' && $heading !== '') {
                    $headings[$code] = $heading;
                }
            }
        }

        return $headings;
    }

    /**
     * @param  array<string, string>  $contractualHeadings
     * @param  array<string, string>  $honorariumHeadings
     */
    private function resolveOfficeAssignment(?Service $service, array $contractualHeadings, array $honorariumHeadings): string
    {
        $plantCode = trim((string) ($service?->PlantCode ?? ''));
        if ($plantCode === '') {
            return '';
        }

        $status = strtoupper(trim((string) ($service?->Status ?? '')));

        return match ($status) {
            'CONTRACTUAL', 'JOB ORDER' => $contractualHeadings[$plantCode] ?? '',
            'HONORARIUM' => $honorariumHeadings[$plantCode] ?? '',
            default => '',
        };
    }
}
