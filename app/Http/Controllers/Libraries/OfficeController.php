<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\Offices\StoreOfficeRequest;
use App\Http\Requests\Libraries\Offices\UpdateOfficeRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\Lookups\OfficeResource;
use App\Models\Office;
use Illuminate\Http\JsonResponse;

class OfficeController extends Controller
{
    /**
     * offices.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $offices = Office::query()
            ->applySearch([
                'Codes',
                'Descriptions',
                'NCode',
                'Abbr',
                'Active'
            ])
            ->applySort(
                allowedColumns: [
                    'code' => 'Codes',
                    'description' => 'Descriptions',
                    'abbr' => 'Abbr',
                    'ncode' => 'NCode',
                    'active' => 'Active'
                ],
                sortColumnString: $request->validated('sort'),
                defaultSort: [
                    'Descriptions' => 'asc',
                    'Codes' => 'asc',
                ]
            )
            ->smartPaginate()
            ->through(fn(Office $item) => OfficeResource::make($item));

        return response()->json($offices);
    }

    /**
     * offices.store
     */
    public function store(StoreOfficeRequest $request)
    {
        $validated = $request->validated();

        $latestOffice = Office::orderBy('Codes', 'desc')->first();
        $nextCode = $latestOffice ? str_pad((string) ((int) $latestOffice->Codes + 1), 5, '0', STR_PAD_LEFT) : '00001';

        $office = Office::create([
            'Codes' => $nextCode,
            'Descriptions' => $validated['description'],
            'Abbr' => $validated['abbr'] ?? '',
            'NCode' => $validated['ncode'] ?? null,
            'Active' => $validated['active'] ?? true,
        ]);

        return new OfficeResource($office);
    }

    /**
     * offices.show
     */
    public function show(Office $office)
    {
        return new OfficeResource($office);
    }

    /**
     * offices.update
     */
    public function update(UpdateOfficeRequest $request, Office $office)
    {
        $validated = $request->validated();

        $office->update([
            'Descriptions' => $validated['description'],
            'Abbr' => $validated['abbr'] ?? '',
            'NCode' => $validated['ncode'] ?? null,
            'Active' => $validated['active'] ?? true,
        ]);

        return new OfficeResource($office);
    }

    /**
     * offices.destroy
     */
    public function destroy(Office $office)
    {
        $office->delete();

        return response()->noContent();
    }
}
