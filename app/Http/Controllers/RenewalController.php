<?php

namespace App\Http\Controllers;

use App\Actions\GeneratePlantCode;
use App\Models\ActiveEmployee;
use App\Models\Division;
use App\Models\Office;
use App\Models\Section;
use App\Models\Service;
use App\Models\SignatoryMayor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RenewalController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'office' => ['required', 'string'],
            'division' => ['required', 'string'],
            'section' => ['required', 'string'],
            'status' => ['required', 'string'],
            'charges' => ['required_unless:status,CASUAL', 'string'],
            'appointment_from' => ['nullable', 'date'],
            'appointment_to' => ['nullable', 'date', 'after_or_equal:appointment_from'],
        ]);

        $appointmentFrom = $validated['appointment_from'];
        $appointmentTo = $validated['appointment_to'];

        $office = Office::where('Codes', $validated['office'])->value('Descriptions') ?? $validated['office'];
        $division = Division::where('Codes', $validated['division'])->value('Descriptions') ?? $validated['division'];
        $section = Section::where('Codes', $validated['section'])->value('Descriptions') ?? $validated['section'];

        $query = ActiveEmployee::query()
            ->with('currentService')
            ->where('Office', $office)
            ->where('Divisions', $division)
            ->where('Sections', $section)
            ->where('Status', $validated['status']);

        if (!empty($validated['charges'])) {
            $query->where('Charges', $validated['charges']);
        }

        if (!empty($appointmentFrom) && !empty($appointmentTo)) {
            $query->where('FromDate', '>=', $appointmentFrom)
                ->where('ToDate', '<=', $appointmentTo);
        }

        $employees = $query->get()->map(function (ActiveEmployee $employee) {
            $service = $employee->currentService;

            return [
                'control_no' => $employee->ControlNo,
                'fullname' => $employee->Name3,
                'office' => $service?->Office,
                'designation' => $service?->Designation,
                'date_from' => $service?->FromDate?->format('m/d/y'),
                'date_to' => $service?->ToDate?->format('m/d/y'),
            ];
        });

        return response()->json([
            'data' => $employees,
        ]);
    }

    public function renew(Request $request, GeneratePlantCode $generatePlantCode)
    {
        $validated = $request->validate([
            'office' => ['required', 'string'],
            'division' => ['required', 'string'],
            'section' => ['required', 'string'],
            'status' => ['required', 'string', Rule::in(['CASUAL', 'HONORARIUM', 'CONTRACTUAL'])],
            'charges' => [
                Rule::requiredIf(fn() => in_array($request->status, ['HONORARIUM', 'CONTRACTUAL'])),
                'nullable',
                'string',
            ],
            'fund' => ['required', 'string'],
            'head' => ['required', 'string'],
            'hrm' => ['required', 'string'],

            'date_prepared' => ['required', 'date'],
            'date_issued' => ['required', 'date'],
            'new_appointment_from' => ['required', 'date'],
            'new_appointment_to' => ['required', 'date'],

            'renewal' => ['required', 'array', 'min:1'],
            'renewal.*.control_no' => ['required', 'string'],
        ]);

        $mayor = SignatoryMayor::getSignatoryMayorName();
        $newPlantCode = $generatePlantCode(
            $validated['office'],
            $validated['division'],
            $validated['section'],
            $validated['date_issued'],
            $validated['status'],
            [
                'fund' => $validated['fund'],
                'head' => $validated['head'],
                'hrm' => $validated['hrm'],
                'mayor' => $mayor ?? '',
                'date_prepared' => $validated['date_prepared'],
            ]
        );

        $controlNos = collect($validated['renewal'])->pluck('control_no')->filter()->values();

        $employees = ActiveEmployee::with('currentService')
            ->whereIn('ControlNo', $controlNos)
            ->get();

        $records = [];
        foreach ($employees as $employee) {
            $currentService = $employee->currentService;
            if (! $currentService) {
                continue;
            }

            $attrs = $currentService->getRawOriginal();
            unset($attrs['PMID']);

            $attrs['FromDate'] = $validated['new_appointment_from'];
            $attrs['ToDate'] = $validated['new_appointment_to'];
            $attrs['Charges'] = in_array($validated['status'], ['HONORARIUM', 'CONTRACTUAL'])
                ? ($validated['charges'] ?? '')
                : ($attrs['Charges'] ?? '');
            $attrs['SepDate'] = '';
            $attrs['SepCause'] = '';
            $attrs['PlantCode'] = $newPlantCode;

            $records[] = $attrs;
        }

        if (! empty($records)) {
            Service::insert($records);
        }

        // TODO: log the activity 

        return response()->json([
            'message' => 'Employees renewed successfully.',
            'count' => count($records),
        ]);
    }
}
