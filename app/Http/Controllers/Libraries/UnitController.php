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
            ->apiSort($request, [
                'office_code' => 'OffCodes',
                'offcodes' => 'OffCodes',
                'division_code' => 'DivCodes',
                'divcodes' => 'DivCodes',
                'section_code' => 'SecCodes',
                'seccodes' => 'SecCodes',
                'unit_code' => 'Codes',
                'code' => 'Codes',
                'codes' => 'Codes',
                'description' => 'Descriptions',
                'descriptions' => 'Descriptions',
                'abbr' => 'Abbr',
                'id' => 'PMID',
                'pmid' => 'PMID',
            ], 'description')
            ->apiPaginate($request)
            ->through(fn (Unit $item) => UnitResource::make($item));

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
