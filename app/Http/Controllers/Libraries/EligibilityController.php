<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\Eligibilities\StoreEligibilityRequest;
use App\Http\Requests\Libraries\Eligibilities\UpdateEligibilityRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\Lookups\EligibilityResource;
use App\Models\CivilService;
use Illuminate\Http\JsonResponse;

class EligibilityController extends Controller
{
    /**
     * eligibilities.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $eligibilities = CivilService::query()
            ->applySearch([
                'Codes',
                'Descriptions',
            ])
            ->applySort(
                allowedColumns: [
                    'code' => 'Codes',
                    'description' => 'Descriptions',
                ],
                sortColumnString: $request->validated('sort'),
                defaultSort: [
                    'Descriptions' => 'asc',
                ]
            )
            ->smartPaginate()
            ->through(fn(CivilService $item) => EligibilityResource::make($item));

        return response()->json($eligibilities);
    }

    /**
     * eligibilities.store
     */
    public function store(StoreEligibilityRequest $request)
    {
        $validated = $request->validated();

        $latestEligibility = CivilService::orderBy('Codes', 'desc')->first();
        $nextCode = $latestEligibility ? str_pad((string) ((int) $latestEligibility->Codes + 1), 5, '0', STR_PAD_LEFT) : '00001';

        $eligibility = CivilService::create([
            'Codes' => $nextCode,
            'Descriptions' => $validated['description'],
        ]);

        return new EligibilityResource($eligibility);
    }

    /**
     * eligibilities.show
     */
    public function show(CivilService $eligibility)
    {
        return new EligibilityResource($eligibility);
    }

    /**
     * eligibilities.update
     */
    public function update(UpdateEligibilityRequest $request, CivilService $eligibility)
    {
        $validated = $request->validated();

        $eligibility->update([
            'Descriptions' => $validated['description'],
        ]);

        return new EligibilityResource($eligibility);
    }

    /**
     * eligibilities.destroy
     */
    public function destroy(CivilService $eligibility)
    {
        $eligibility->delete();

        return response()->noContent();
    }
}
