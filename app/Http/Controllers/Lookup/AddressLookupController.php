<?php

namespace App\Http\Controllers\Lookup;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\Region;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressLookupController extends Controller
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
        // $regionId = $request->query('region_id');
        $regionName = $request->query('region_name') ?? $request->query('region');

        $provinces = Province::query()
            // ->when($regionId, fn($query) => $query->where('region_id', $regionId))
            // ->when($regionName, fn($query) => $query->whereHas(
            //     'region',
            //     fn($q) => $q->whereRaw('LOWER(TRIM(region_name)) = ?', [mb_strtolower(trim($regionName))])
            // ))
            ->when($regionName, fn ($query) => $query->whereHas(
                'region',
                fn ($q) => $q->where('region_name', trim($regionName))
            ))
            ->select(['province_id', 'region_id', 'province_name'])
            ->orderBy('province_name')
            ->get();

        return response()->json($provinces);
    }

    public function municipalities(Request $request): JsonResponse
    {
        $provinceId = $request->query('province_id');
        $provinceName = $request->query('province_name') ?? $request->query('province');
        $regionName = $request->query('region_name') ?? $request->query('region');

        $municipalities = Municipality::query()
            ->when($provinceId, fn ($query) => $query->where('province_id', $provinceId))
            // ->when($provinceName, fn($query) => $query->whereHas(
            //     'province',
            //     fn($q) => $q->whereRaw('LOWER(TRIM(province_name)) = ?', [mb_strtolower(trim($provinceName))])
            // ))
            // ->when($regionName, fn($query) => $query->whereHas(
            //     'province.region',
            //     fn($q) => $q->whereRaw('LOWER(TRIM(region_name)) = ?', [mb_strtolower(trim($regionName))])
            // ))
            ->when($provinceName, fn ($query) => $query->whereHas(
                'province',
                fn ($q) => $q->where('province_name', trim($provinceName))
            ))
            ->when($regionName, fn ($query) => $query->whereHas(
                'province.region',
                fn ($q) => $q->where('region_name', trim($regionName))
            ))
            ->select(['municipality_id', 'province_id', 'municipality_name'])
            ->orderBy('municipality_name')
            ->get();

        return response()->json($municipalities);
    }

    public function barangays(Request $request): JsonResponse
    {
        $municipalityId = $request->query('municipality_id');
        $municipalityName = $request->query('municipality_name') ?? $request->query('municipality');
        $provinceName = $request->query('province_name') ?? $request->query('province');

        $barangays = Barangay::query()
            ->when($municipalityId, fn ($query) => $query->where('municipality_id', $municipalityId))
            // ->when($municipalityName, fn($query) => $query->whereHas(
            //     'municipality',
            //     fn($q) => $q->whereRaw('LOWER(TRIM(municipality_name)) = ?', [mb_strtolower(trim($municipalityName))])
            // ))
            // ->when($provinceName, fn($query) => $query->whereHas(
            //     'municipality.province',
            //     fn($q) => $q->whereRaw('LOWER(TRIM(province_name)) = ?', [mb_strtolower(trim($provinceName))])
            // ))
            ->when($municipalityName, fn ($query) => $query->whereHas(
                'municipality',
                fn ($q) => $q->where('municipality_name', trim($municipalityName))
            ))
            ->when($provinceName, fn ($query) => $query->whereHas(
                'municipality.province',
                fn ($q) => $q->where('province_name', trim($provinceName))
            ))
            ->select(['barangay_id', 'municipality_id', 'barangay_name'])
            ->orderBy('barangay_name')
            ->get();

        return response()->json($barangays);
    }
}
