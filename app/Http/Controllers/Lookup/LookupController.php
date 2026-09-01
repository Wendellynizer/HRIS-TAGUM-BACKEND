<?php

namespace App\Http\Controllers\Lookup;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CivilService;
use App\Models\Education;
use App\Models\Office;
use App\Models\Salary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    public function branches(): JsonResponse
    {
        $branches = Branch::query()
            ->select(['PMID', 'Codes', 'Descriptions'])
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

    public function offices(Request $request): JsonResponse
    {
        $offices = Office::query()
            ->when($request->has('active'), fn ($query) => $query->where('Active', $request->boolean('active')))
            ->select(['PMID', 'Codes', 'Descriptions', 'Abbr', 'NCode', 'Active'])
            ->orderBy('Descriptions')
            ->get();

        return response()->json($offices);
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
}
