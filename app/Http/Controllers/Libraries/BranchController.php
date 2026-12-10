<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\Branches\StoreBranchRequest;
use App\Http\Requests\Libraries\Branches\UpdateBranchRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\Lookups\BranchResource;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;

class BranchController extends Controller
{
    /**
     * branches.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $branches = Branch::query()
            ->applySearch(
                ['Codes', 'Descriptions'],
                $request->validated('search')
            )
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
            ->through(fn(Branch $item) => BranchResource::make($item));

        return response()->json($branches);
    }

    /**
     * branches.store
     */
    public function store(StoreBranchRequest $request)
    {
        $validated = $request->validated();

        $latestBranch = Branch::orderBy('Codes', 'desc')->first();
        $nextCode = $latestBranch ? str_pad((string) ((int) $latestBranch->Codes + 1), 5, '0', STR_PAD_LEFT) : '00001';

        $branch = Branch::create([
            'Codes' => $nextCode,
            'Descriptions' => $validated['description'],
        ]);

        return new BranchResource($branch);
    }

    /**
     * branches.show
     */
    public function show(Branch $branch)
    {
        return new BranchResource($branch);
    }

    /**
     * branches.update
     */
    public function update(UpdateBranchRequest $request, Branch $branch)
    {
        $validated = $request->validated();

        $branch->update([
            'Descriptions' => $validated['description'],
        ]);

        return new BranchResource($branch);
    }

    /**
     * branches.destroy
     */
    public function destroy(Branch $branch)
    {
        $branch->delete();

        return response()->noContent();
    }
}
