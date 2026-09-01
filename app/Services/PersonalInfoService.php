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
}
