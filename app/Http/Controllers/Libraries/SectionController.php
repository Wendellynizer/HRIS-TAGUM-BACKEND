<?php

namespace App\Http\Controllers\Libraries;

use App\Http\Controllers\Controller;
use App\Http\Requests\Libraries\Sections\StoreSectionRequest;
use App\Http\Requests\Libraries\Sections\UpdateSectionRequest;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\Lookups\SectionResource;
use App\Models\Section;
use Illuminate\Http\JsonResponse;

class SectionController extends Controller
{
    /**
     * sections.index
     */
    public function index(PaginationRequest $request): JsonResponse
    {
        $sections = Section::query()
            ->applySearch([
                'Codes',
                'Descriptions',
            ])
            ->applySort(
                allowedColumns: [
                    'office_code' => 'OffCodes',
                    'division_code' => 'DivCodes',
                    'code' => 'Codes',
                    'description' => 'Descriptions',
                    'abbr' => 'Abbr',
                ],
                sortColumnString: $request->validated('sort'),
                defaultSort: [
                    'Descriptions' => 'asc',
                ]
            )
            ->smartPaginate()
            ->through(fn(Section $item) => SectionResource::make($item));

        return response()->json($sections);
    }

    /**
     * sections.store
     */
    public function store(StoreSectionRequest $request)
    {
        $validated = $request->validated();

        $latestSection = Section::where('OffCodes', $validated['office_code'])
            ->where('DivCodes', $validated['division_code'])
            ->orderBy('Codes', 'desc')
            ->first();
        $nextCode = $latestSection ? str_pad((string) ((int) $latestSection->Codes + 1), 5, '0', STR_PAD_LEFT) : '00000';

        $section = Section::create([
            'OffCodes' => $validated['office_code'],
            'DivCodes' => $validated['division_code'],
            'Codes' => $nextCode,
            'Descriptions' => $validated['description'],
            'Abbr' => $validated['abbr'] ?? '',
        ]);

        return new SectionResource($section);
    }

    /**
     * sections.show
     */
    public function show(Section $section)
    {
        return new SectionResource($section);
    }

    /**
     * sections.update
     */
    public function update(UpdateSectionRequest $request, Section $section)
    {
        $validated = $request->validated();

        $section->update([
            'Descriptions' => $validated['description'],
            'Abbr' => $validated['abbr'] ?? '',
        ]);

        return new SectionResource($section);
    }

    /**
     * sections.destroy
     */
    public function destroy(Section $section)
    {
        $section->delete();

        return response()->noContent();
    }
}
