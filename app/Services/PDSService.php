<?php

namespace App\Services;

use App\Mappers\PersonalInfoMapper;
use App\Models\PersonalInfo;
use App\Repositories\PDSRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PDSService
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
        private readonly PDSRepository $repository,
        private readonly PersonalInfoMapper $mapper,
    ) {}


    public function createPDS(array $data): PersonalInfo
    {
        return DB::transaction(function () use ($data): PersonalInfo {

            if (is_array($data['personal_addt'])) {

                $address = $this->formatResidentialAddress($data['personal_addt']);

                if ($address !== null) {
                    $data['address'] = $address;
                }
            }

            return $this->repository->create(
                $this->mapper->mapPersonalInfo($data, $this->generateControlNo()),
                $this->mapper->mapRelatedData($data),
            );
        });
    }


    public function update(PersonalInfo $personalInfo, array $data): PersonalInfo
    {
        return DB::transaction(function () use ($personalInfo, $data) {

            $address = $this->buildUpdatedAddress($personalInfo, $data);

            if ($address !== null) {
                $data['address'] = $address;
            }

            $personalData = $this->mapper->mapPersonalInfo($data);

            // if (array_key_exists('Pics', $personalData) && $personalData['Pics'] === null) {
            //     if ($personalInfo->Pics && Storage::disk('public')->exists($personalInfo->Pics)) {
            //         Storage::disk('public')->delete($personalInfo->Pics);
            //     }
            // }

            return $this->repository->update(
                $personalInfo,
                $personalData,
                $this->mapper->mapRelatedDataForUpdate($data)
            );
        });
    }

    public function uploadPhoto(PersonalInfo $personalInfo, UploadedFile $file): PersonalInfo
    {
        // Delete old if exists
        if ($personalInfo->Pics && Storage::disk('external_storage')->exists($personalInfo->Pics)) {
            Storage::disk('external_storage ')->delete($personalInfo->Pics);
        }

        $path = $file->store('pds-profile-photo', 'external_storage');

        $this->repository->updatePhoto($personalInfo, $path);

        return $personalInfo->fresh();
    }

    public function delete(PersonalInfo $personalInfo): bool
    {
        return DB::transaction(function () use ($personalInfo): bool {
            if ($personalInfo->Pics && Storage::disk('external_storage')->exists($personalInfo->Pics)) {
                Storage::disk('external_storage')->delete($personalInfo->Pics);
            }

            return $this->repository->delete($personalInfo);
        });
    }


    public function deletePhoto(PersonalInfo $personalInfo): PersonalInfo
    {
        if ($personalInfo->Pics && Storage::disk('external_storage')->exists($personalInfo->Pics)) {
            Storage::disk('external_storage')->delete($personalInfo->Pics);
        }

        $this->repository->updatePhoto($personalInfo, null);

        return $personalInfo->fresh();
    }


    private function generateControlNo(): string
    {
        $maxControlNo = PersonalInfo::query()
            ->lockForUpdate()
            ->selectRaw('MAX(CAST(ControlNo AS BIGINT)) as max_no')
            ->value('max_no');

        $nextNumber = ((int) $maxControlNo) + 1;

        return str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
    }

    private function hasResidentialAddress(array $addt): bool
    {
        foreach (self::RESIDENTIAL_ADDRESS_KEYS as $key) {
            if (array_key_exists($key, $addt)) {
                return true;
            }
        }

        return false;
    }


    private function buildUpdatedAddress(PersonalInfo $personalInfo, array $data): ?string
    {
        $addt = $data['personal_addt'] ?? null;

        if (! is_array($addt) || ! $this->hasResidentialAddress($addt)) {
            return null;
        }

        $existing = $personalInfo->personalInfoAdditional;
        $mergedAddt = [];

        foreach (self::RESIDENTIAL_ADDRESS_KEYS as $key) {
            $mergedAddt[$key] = array_key_exists($key, $addt)
                ? $addt[$key]
                : $existing?->{ucfirst($key)};
        }

        return $this->formatResidentialAddress($mergedAddt);
    }


    private function formatResidentialAddress(array $addt): ?string
    {
        $streetPart = trim(implode(' ', array_filter([
            trim((string) ($addt['rhouse'] ?? '')),
            trim((string) ($addt['rstreet'] ?? '')),
            trim((string) ($addt['rsubdivision'] ?? '')),
        ], fn($val) => $val !== '')));

        $addressParts = array_filter([
            $streetPart,
            trim((string) ($addt['rbarangay'] ?? '')),
            trim((string) ($addt['rcity'] ?? '')),
            trim((string) ($addt['rprovince'] ?? '')),
        ], fn($val) => $val !== '');

        return ! empty($addressParts) ? implode(', ', $addressParts) : null;
    }
}
