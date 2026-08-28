<?php

namespace App\Http\Controllers\Lookup;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\Region;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationLookupController extends Controller
{
    public function regions(): JsonResponse
    {
        $regions = Region::query()
            ->select(['region_id', 'region_name', 'region_description'])
            ->orderBy('region_name')
            ->get();

        return response()->json($regions);
    }

    public function provinces(Request $request): JsonResponse
    {
        $regionId = $request->query('region_id');

        $provinces = Province::query()
            ->when($regionId, fn ($query) => $query->where('region_id', $regionId))
            ->select(['province_id', 'region_id', 'province_name'])
            ->orderBy('province_name')
            ->get();

        return response()->json($provinces);
    }

    public function municipalities(Request $request): JsonResponse
    {
        $provinceId = $request->query('province_id');

        $municipalities = Municipality::query()
            ->when($provinceId, fn ($query) => $query->where('province_id', $provinceId))
            ->select(['municipality_id', 'province_id', 'municipality_name'])
            ->orderBy('municipality_name')
            ->get();

        return response()->json($municipalities);
    }

    public function barangays(Request $request): JsonResponse
    {
        $municipalityId = $request->query('municipality_id');

        $barangays = Barangay::query()
            ->when($municipalityId, fn ($query) => $query->where('municipality_id', $municipalityId))
            ->select(['barangay_id', 'municipality_id', 'barangay_name'])
            ->orderBy('barangay_name')
            ->get();

        return response()->json($barangays);
    }
}
