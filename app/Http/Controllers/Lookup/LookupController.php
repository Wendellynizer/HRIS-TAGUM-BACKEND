<?php

namespace App\Http\Controllers\Lookup;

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
use App\Models\Education;
use App\Models\EmployeeStatus;
use App\Models\Fund;
use App\Models\Office;
use App\Models\Salary;
use App\Models\SalarySchedule;
use App\Models\Section;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

    /**
     * lookups.offices.
     *
     * @response array{
     *      id: int,
     *      code: string,
     *      description: string,
     *      abbr: string,
     *      ncode: string,
     *      active: bool,
     *      divisions: array{
     *          id: int,
     *          office_code: string,
     *          code: string,
     *          description: string,
     *          abbr: string
     *      }
     * }
     */
    public function offices(): JsonResponse
    {
        $offices = Office::query()
            // ->when($request->has('active'), fn ($query) => $query->where('Active', $request->boolean('active')))
            ->with(['divisions'])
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
            'office_code' => 'nullable|string',
            'division_code' => 'nullable|string',
        ]);

        $officeCode = $validated['office_code'] ?? '';
        $divisionCode = $validated['division_code'] ?? '';

        $sections = Section::query()
            ->when($officeCode, function ($query) use ($officeCode, $divisionCode) {
                return $query
                    ->where('OffCodes', $officeCode)
                    ->where('DivCodes', $divisionCode);
            })
            ->orderBy('Descriptions')
            ->get();

        return response()->json(SectionResource::collection($sections));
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
            ->map(fn ($c) => trim((string) $c))
            ->unique()
            ->reject(fn ($c) => strtoupper($c) === 'NONE' || $c === '')
            ->prepend('NONE')
            ->values();

        return response()->json($sepCauses);
    }

    public function funds(): JsonResponse
    {
        $funds = Fund::query()
            ->select(['PMID as id', 'Codes as code', 'Descriptions as description'])
            ->orderBy('Descriptions')
            ->get();

        return response()->json($funds);
    }

    public function contractualCharges(): JsonResponse
    {
        $charges = Service::query()
            ->whereNotNull('Charges')
            ->whereNot('Charges', 'like', 'HON%')
            ->select('Charges')
            ->distinct()
            ->orderBy('Charges')
            ->pluck('Charges');

        return response()->json($charges);
    }

    public function honorariumCharges(): JsonResponse
    {
        $charges = Service::query()
            ->whereNotNull('Charges')
            ->where(function ($q) {
                $q->where('Charges', 'like', 'HON%')
                    ->orWhere('Charges', 'like', 'HMO%');
            })
            ->select('Charges')
            ->distinct()
            ->orderBy('Charges')
            ->pluck('Charges')
            ->prepend('0');

        return response()->json($charges);
    }
}
