<?php

namespace App\Services;

use App\Models\Service;
use App\Repositories\ServiceRecordRepository;

class ServiceRecordService
{
    public function __construct(
        private readonly ServiceRecordRepository $repository,
    ) {}

    public function createServiceRecord(string $controlNo, array $data)
    {
        // directly create if admin
        $createdRequest = $this->repository->create([
            ...$data,
            'ControlNo' => $controlNo,
        ]);

        return $createdRequest;
    }

    public function updateServiceRecord(Service $service, array $data): Service
    {
        return $this->repository->update($service, $data);
    }

    public function deleteServiceRecord(Service $service): bool
    {
        return $this->repository->delete($service);
    }
}
