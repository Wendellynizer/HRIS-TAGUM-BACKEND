<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\Units\StoreUnitRequest;
use App\Http\Requests\Libraries\Units\UpdateUnitRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\Lookups\UnitResource;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;

class UnitController extends Controller
{
    /**
     * units.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $units = Unit::query()
            ->leftJoin('yOffice', 'yOffice.Codes', '=', 'yUnit.OffCodes')
            ->leftJoin('yDivision', function ($join) {
                $join->on('yDivision.Codes', '=', 'yUnit.DivCodes')
                    ->on('yDivision.OffCodes', '=', 'yUnit.OffCodes');
            })
            ->leftJoin('ySection', function ($join) {
                $join->on('ySection.Codes', '=', 'yUnit.SecCodes')
                    ->on('ySection.DivCodes', '=', 'yUnit.DivCodes')
                    ->on('ySection.OffCodes', '=', 'yUnit.OffCodes');
            })
            ->select([
                'yUnit.*',
                'yOffice.Descriptions as office_name',
                'yDivision.Descriptions as division_name',
                'ySection.Descriptions as section_name',
            ])
            ->applySearch([
                'yUnit.OffCodes',
                'yUnit.DivCodes',
                'yUnit.SecCodes',
                'yUnit.Codes',
                'yUnit.Descriptions',
                'yUnit.Abbr',
                'yOffice.Descriptions',
                'yOffice.Abbr',
                'yDivision.Descriptions',
                'ySection.Descriptions',
            ])
            ->applySort(
                allowedColumns: [
                    'office_code' => 'yUnit.OffCodes',
                    'office_name' => 'yOffice.Descriptions',
                    'division_code' => 'yUnit.DivCodes',
                    'division_name' => 'yDivision.Descriptions',
                    'section_code' => 'yUnit.SecCodes',
                    'section_name' => 'ySection.Descriptions',
                    'code' => 'yUnit.Codes',
                    'unit_code' => 'yUnit.Codes',
                    'description' => 'yUnit.Descriptions',
                    'abbr' => 'yUnit.Abbr',
                ],
                sortColumnString: $request->validated('sort'),
                defaultSort: [
                    'yUnit.Descriptions' => 'asc',
                ]
            )
            ->smartPaginate()
            ->through(fn(Unit $item) => UnitResource::make($item));

        return response()->json($units);
    }

    /**
     * units.store
     */
    public function store(StoreUnitRequest $request)
    {
        $validated = $request->validated();

        $latestUnit = Unit::where('OffCodes', $validated['office_code'])
            ->where('DivCodes', $validated['division_code'])
            ->where('SecCodes', $validated['section_code'])
            ->orderBy('Codes', 'desc')
            ->first();
        $nextCode = $latestUnit ? str_pad((string) ((int) $latestUnit->Codes + 1), 5, '0', STR_PAD_LEFT) : '00000';

        $unit = Unit::create([
            'OffCodes' => $validated['office_code'],
            'DivCodes' => $validated['division_code'],
            'SecCodes' => $validated['section_code'],
            'Codes' => $nextCode,
            'Descriptions' => $validated['description'],
            'Abbr' => $validated['abbr'] ?? '',
        ]);

        return new UnitResource($unit);
    }

    /**
     * units.show
     */
    public function show(Unit $unit)
    {
        return new UnitResource($unit);
    }

    /**
     * units.update
     */
    public function update(UpdateUnitRequest $request, Unit $unit)
    {
        $validated = $request->validated();

        $unit->update([
            'Descriptions' => $validated['description'],
            'Abbr' => $validated['abbr'] ?? '',
        ]);

        return new UnitResource($unit);
    }

    /**
     * units.destroy
     */
    public function destroy(Unit $unit)
    {
        $unit->delete();

        return response()->noContent();
    }
}
