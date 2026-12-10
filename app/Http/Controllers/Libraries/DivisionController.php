<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\Divisions\StoreDivisionRequest;
use App\Http\Requests\Libraries\Divisions\UpdateDivisionRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\Lookups\DivisionResource;
use App\Models\Division;
use Illuminate\Http\JsonResponse;

class DivisionController extends Controller
{
    /**
     * divisions.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $divisions = Division::query()
            ->leftJoin('yOffice', 'yOffice.Codes', '=', 'yDivision.OffCodes')
            ->select([
                'yDivision.*',
                'yOffice.Descriptions as office_name',
            ])
            ->applySearch([
                'yDivision.OffCodes',
                'yDivision.Codes',
                'yDivision.Descriptions',
                'yDivision.Abbr',
                'yOffice.Descriptions',
                'yOffice.Abbr',
            ])
            ->applySort(
                allowedColumns: [
                    'office_code' => 'yDivision.OffCodes',
                    'office_name' => 'yOffice.Descriptions',
                    'code' => 'yDivision.Codes',
                    'description' => 'yDivision.Descriptions',
                    'abbr' => 'yDivision.Abbr',
                ],
                sortColumnString: $request->validated('sort'),
                defaultSort: [
                    'yDivision.Descriptions' => 'asc',
                    'yDivision.Codes' => 'asc',
                ]
            )
            ->smartPaginate()
            ->through(fn(Division $item) => DivisionResource::make($item));

        return response()->json($divisions);
    }

    /**
     * divisions.store
     */
    public function store(StoreDivisionRequest $request)
    {
        $validated = $request->validated();

        $latestDivision = Division::where('OffCodes', $validated['office_code'])
            ->orderBy('Codes', 'desc')
            ->first();
        $nextCode = $latestDivision ? str_pad((string) ((int) $latestDivision->Codes + 1), 5, '0', STR_PAD_LEFT) : '00000';

        $division = Division::create([
            'OffCodes' => $validated['office_code'],
            'Codes' => $nextCode,
            'Descriptions' => $validated['description'],
            'Abbr' => $validated['abbr'] ?? '',
        ]);

        return new DivisionResource($division);
    }

    /**
     * divisions.show
     */
    public function show(Division $division)
    {
        return new DivisionResource($division);
    }

    /**
     * divisions.update
     */
    public function update(UpdateDivisionRequest $request, Division $division)
    {
        $validated = $request->validated();

        $division->update([
            'Descriptions' => $validated['description'],
            'Abbr' => $validated['abbr'] ?? '',
        ]);

        return new DivisionResource($division);
    }

    /**
     * divisions.destroy
     */
    public function destroy(Division $division)
    {
        $division->delete();

        return response()->noContent();
    }
}
