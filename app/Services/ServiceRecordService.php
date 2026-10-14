<?php

namespace App\Services;

use App\Models\Service;
use App\Repositories\ServiceChangeRequestRepository;
use App\Repositories\ServiceRecordRepository;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ServiceRecordService
{
    public function __construct(
        private readonly ServiceRecordRepository $repository,
        private readonly ServiceChangeRequestRepository $serviceChangeRequestRepository,
    ) {}

    public function createServiceRecord(string $controlNo, array $data): Service
    {
        // directly create if admin
        $createdRequest = $this->repository->create([
            ...$data,
            'ControlNo' => $controlNo,
        ]);

        return $createdRequest;
    }

    public function findServiceRecord(int|string $id): Service
    {
        return $this->repository->findOrFail($id);
    }

    public function findServiceRecordIfExists(int|string $id): ?Service
    {
        return $this->repository->find($id);
    }

    public function updateServiceRecord(Service $service, array $data): Service
    {
        return $this->repository->update($service, $data);
    }

    public function deleteServiceRecord(Service $service, int|string|null $excludeRequestId = null): bool
    {
        if ($this->serviceChangeRequestRepository->hasPendingForService($service->PMID, $excludeRequestId)) {
            throw new UnprocessableEntityHttpException('Cannot delete service record with an active pending change request. Review or reject the change request first.');
        }

        return $this->repository->delete($service);
    }
}
