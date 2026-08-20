<?php

namespace App\Services;

use App\Mappers\PersonalInfoMapper;
use App\Models\PersonalInfo;
use App\Repositories\PersonalInfoRepository;
use Illuminate\Support\Facades\DB;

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
            return $this->repository->update(
                $personalInfo,
                $this->mapper->mapPersonalInfoForUpdate($data),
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
            return $this->repository->delete($personalInfo);
        });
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
