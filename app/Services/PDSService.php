<?php

namespace App\Services;

use App\Mappers\PersonalInfoMapper;
use App\Models\PersonalInfo;
use App\Repositories\PersonalInfoRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PersonalInfoService
{
    private const RESIDENTIAL_ADDRESS_KEYS = [
        'rhouse',
        'rstreet',
        'rsubdivision',
        'rbarangay',
        'rcity',
        'rprovince',
    ];

    public function __construct(
        private readonly PersonalInfoRepository $repository,
        private readonly PersonalInfoMapper $mapper,
    ) {}

    /**
     * Create new personal info record.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PersonalInfo
    {
        return DB::transaction(function () use ($data): PersonalInfo {
            $controlNo = $this->generateControlNo();

            if (! empty($data['personal_addt']) && is_array($data['personal_addt']) && $this->hasResidentialAddress($data['personal_addt'])) {
                $address = $this->formatResidentialAddress($data['personal_addt']);
                if ($address !== null) {
                    $data['address'] = $address;
                }
            }

            return $this->repository->create(
                $this->mapper->mapPersonalInfo($data, $controlNo),
                $this->mapper->mapRelatedData($data),
            );
        });
    }

    /**
     * Update existing personal info and sync all related records.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(PersonalInfo $personalInfo, array $data): PersonalInfo
    {
        return DB::transaction(function () use ($personalInfo, $data): PersonalInfo {
            if (! empty($data['personal_addt']) && is_array($data['personal_addt']) && $this->hasResidentialAddress($data['personal_addt'])) {
                $existing = $personalInfo->personalInfoAdditional;
                $mergedAddt = [
                    'rhouse' => array_key_exists('rhouse', $data['personal_addt']) ? $data['personal_addt']['rhouse'] : $existing?->Rhouse,
                    'rstreet' => array_key_exists('rstreet', $data['personal_addt']) ? $data['personal_addt']['rstreet'] : $existing?->Rstreet,
                    'rsubdivision' => array_key_exists('rsubdivision', $data['personal_addt']) ? $data['personal_addt']['rsubdivision'] : $existing?->Rsubdivision,
                    'rbarangay' => array_key_exists('rbarangay', $data['personal_addt']) ? $data['personal_addt']['rbarangay'] : $existing?->Rbarangay,
                    'rcity' => array_key_exists('rcity', $data['personal_addt']) ? $data['personal_addt']['rcity'] : $existing?->Rcity,
                    'rprovince' => array_key_exists('rprovince', $data['personal_addt']) ? $data['personal_addt']['rprovince'] : $existing?->Rprovince,
                ];

                $address = $this->formatResidentialAddress($mergedAddt);
                if ($address !== null) {
                    $data['address'] = $address;
                }
            }

            $personalData = $this->mapper->mapPersonalInfoForUpdate($data);

            if (array_key_exists('Pics', $personalData) && $personalData['Pics'] === null) {
                if ($personalInfo->Pics && Storage::disk('public')->exists($personalInfo->Pics)) {
                    Storage::disk('public')->delete($personalInfo->Pics);
                }
            }

            return $this->repository->update(
                $personalInfo,
                $personalData,
                $this->mapper->mapRelatedDataForUpdate($data)
            );
        });
    }

    /**
     * Delete existing personal info and all related records.
     */
    public function delete(PersonalInfo $personalInfo): bool
    {
        return DB::transaction(function () use ($personalInfo): bool {
            if ($personalInfo->Pics && Storage::disk('public')->exists($personalInfo->Pics)) {
                Storage::disk('public')->delete($personalInfo->Pics);
            }

            return $this->repository->delete($personalInfo);
        });
    }

    public function uploadPhoto(PersonalInfo $personalInfo, UploadedFile $file): PersonalInfo
    {
        // Delete old if exists
        if ($personalInfo->Pics && Storage::disk('public')->exists($personalInfo->Pics)) {
            Storage::disk('public')->delete($personalInfo->Pics);
        }

        $path = $file->store('pds-profile-photo', 'public');

        $this->repository->updatePhoto($personalInfo, $path);

        return $personalInfo->fresh();
    }

    public function deletePhoto(PersonalInfo $personalInfo): PersonalInfo
    {
        if ($personalInfo->Pics && Storage::disk('public')->exists($personalInfo->Pics)) {
            Storage::disk('public')->delete($personalInfo->Pics);
        }

        $this->repository->updatePhoto($personalInfo, null);

        return $personalInfo->fresh();
    }

    /**
     * Generate next incremental 6-digit zero-padded ControlNo.
     */
    private function generateControlNo(): string
    {
        $maxControlNo = PersonalInfo::query()
            ->lockForUpdate()
            ->selectRaw('MAX(CAST(ControlNo AS BIGINT)) as max_no')
            ->value('max_no');

        $nextNumber = ((int) $maxControlNo) + 1;

        return str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Format full residential address from personal_addt data.
     * Format: rhouse or rstreet or rsubdivision, rbarangay, city, province
     *
     * @param  array<string, mixed>  $addt
     */
    private function formatResidentialAddress(array $addt): ?string
    {
        $streetPart = trim(implode(' ', array_filter([
            trim((string) ($addt['rhouse'] ?? '')),
            trim((string) ($addt['rstreet'] ?? '')),
            trim((string) ($addt['rsubdivision'] ?? '')),
        ], fn ($val) => $val !== '')));

        $addressParts = array_filter([
            $streetPart,
            trim((string) ($addt['rbarangay'] ?? '')),
            trim((string) ($addt['rcity'] ?? '')),
            trim((string) ($addt['rprovince'] ?? '')),
        ], fn ($val) => $val !== '');

        return ! empty($addressParts) ? implode(', ', $addressParts) : null;
    }

    /**
     * Check if any residential address key exists in the payload.
     *
     * @param  array<string, mixed>  $addt
     */
    private function hasResidentialAddress(array $addt): bool
    {
        foreach (self::RESIDENTIAL_ADDRESS_KEYS as $key) {
            if (array_key_exists($key, $addt)) {
                return true;
            }
        }

        return false;
    }
}
