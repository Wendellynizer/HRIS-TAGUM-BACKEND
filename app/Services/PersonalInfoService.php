<?php

namespace App\Services;

use App\Mappers\PersonalInfoMapper;
use App\Models\PDSUpdate\PersonalInfoUpdate;
use App\Models\PersonalInfo;
use App\Repositories\PersonalInfoRepository;
use Illuminate\Support\Facades\DB;

class PersonalInfoService
{
    public function __construct(
        private readonly PersonalInfoRepository $repository,
        private readonly PersonalInfoMapper $mapper,
    ) {}

    public function create(array $data): PersonalInfo
    {
        return DB::transaction(function () use ($data): PersonalInfo {

            $controlNo = $this->generateControlNo();

            return $this->repository->create(
                $this->mapper->mapPersonalInfo($data, $controlNo),
                $this->mapper->relatedData($data),
            );
        });
    }

    /**
     * Create PDS update requests (1 row per changed field in tblPDSUpdates).
     *
     * @param  array<int, array{control_no?: string, field: string, label?: ?string, dfrom: ?string, dto: ?string, type: string}>  $data
     * @return array{session_id: string, count: int, changes: array<int, array<string, mixed>>}
     */
    public function requestUpdate(PersonalInfo $personalInfo, array $data): array
    {
        return DB::transaction(function () use ($personalInfo, $data): array {

            $sessionId = $this->generateSessionId($personalInfo->ControlNo);

            // appending current personalinfo control_no to data
            $data = array_map(fn (array $item): array => [
                ...$item,
                'control_no' => $personalInfo->ControlNo,
            ], $data);

            $mappedData = $this->mapper->mapPersonalInfoUpdates($data, $sessionId);

            if (! empty($mappedData)) {
                $this->repository->createUpdateRequests($mappedData);
            }

            return [
                'session_id' => $sessionId,
                'count' => count($mappedData),
                'changes' => $mappedData,
            ];
        });
    }

    private function generateSessionId(string $controlNo): string
    {
        $maxSessionId = PersonalInfoUpdate::query()
            ->where('ControlNo', $controlNo)
            ->max('sessionID');

        return (string) (((int) $maxSessionId) + 1);
    }

    private function generateControlNo(): string
    {
        $maxControlNo = PersonalInfo::query()->max('ControlNo');

        $nextNumber = ((int) $maxControlNo) + 1;

        return str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
    }
}
