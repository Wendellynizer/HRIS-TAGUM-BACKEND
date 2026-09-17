<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\Designations\StoreDesignationRequest;
use App\Http\Requests\Libraries\Designations\UpdateDesignationRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\Lookups\DesignationResource;
use App\Models\Designation;
use Illuminate\Http\JsonResponse;

class DesignationController extends Controller
{
    /**
     * designations.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $designations = Designation::query()
            ->apiSort($request, [
                'code' => 'Codes',
                'description' => 'Descriptions',
                'status' => 'Status',
                'grade' => 'Grade',
                'id' => 'PMID',
            ], 'Descriptions')
            ->apiPaginate($request)
            ->through(fn (Designation $item) => DesignationResource::make($item));

        return response()->json($designations);
    }

    /**
     * designations.store
     */
    public function store(StoreDesignationRequest $request)
    {
        $validated = $request->validated();

        $latestDesignation = Designation::orderBy('Codes', 'desc')->first();
        $nextCode = $latestDesignation ? str_pad((string) ((int) $latestDesignation->Codes + 1), 5, '0', STR_PAD_LEFT) : '00001';

        $designation = Designation::create([
            'Codes' => $nextCode,
            'Descriptions' => $validated['description'],
            'Status' => $validated['status'],
            'Grade' => $validated['grade'] ?? null,
        ]);

        return new DesignationResource($designation);
    }

    /**
     * designations.show
     */
    public function show(Designation $designation)
    {
        return new DesignationResource($designation);
    }

    /**
     * designations.update
     */
    public function update(UpdateDesignationRequest $request, Designation $designation)
    {
        $validated = $request->validated();

        $designation->update([
            'Descriptions' => $validated['description'],
            'Status' => $validated['status'],
            'Grade' => $validated['grade'] ?? null,
        ]);

        return new DesignationResource($designation);
    }

    /**
     * designations.destroy
     */
    public function destroy(Designation $designation)
    {
        $designation->delete();

        return response()->noContent();
    }
}
