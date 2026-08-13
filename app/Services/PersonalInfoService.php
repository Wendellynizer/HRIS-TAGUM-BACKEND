<?php

namespace App\Services;

use App\Models\PersonalInfo;
use App\Repositories\PersonalInfoRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Mappers\PersonalInfoMapper;

class PersonalInfoService
{
    public function __construct(
        private readonly PersonalInfoRepository $repository,
        private readonly PersonalInfoMapper $mapper,
    ) {
    }

    public function create(array $data): PersonalInfo
    {
        return DB::transaction(function () use ($data): PersonalInfo {

            $controlNo = $this->generateControlNo();

            return $this->repository->create(
                $this->mapper->personalInfo($data, $controlNo),
                $this->mapper->relatedData($data),   
            );
        });
    }

    private function generateControlNo(): string
    {
        return 'PDS-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6));
    }
}