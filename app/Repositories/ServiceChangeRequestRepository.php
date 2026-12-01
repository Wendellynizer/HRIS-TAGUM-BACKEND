<?php

namespace App\Repositories;

use App\Enums\ApprovalStatus;
use App\Models\ServiceChangeRequest;

class ServiceChangeRequestRepository
{
    public function create(array $data): ServiceChangeRequest
    {
        $changeRequest = ServiceChangeRequest::create($data);

        return $changeRequest;
    }

    public function getCurrentPendingRequest(string $controlNo): ?ServiceChangeRequest
    {
        return ServiceChangeRequest::where('control_no', $controlNo)
            ->where('status', ApprovalStatus::Pending->value)
            ->first();
    }

    public function hasPendingForService(int|string $serviceId, int|string|null $excludeRequestId = null): bool
    {
        return ServiceChangeRequest::where('service_id', $serviceId)
            ->where('status', ApprovalStatus::Pending->value)
            ->when($excludeRequestId, fn ($q) => $q->where('id', '!=', $excludeRequestId))
            ->exists();
    }

    public function clearServiceReference(int|string $serviceId): int
    {
        return ServiceChangeRequest::where('service_id', $serviceId)->update(['service_id' => null]);
    }

    public function countPendingRequests(): int
    {
        return ServiceChangeRequest::where('status', ApprovalStatus::Pending->value)->count();
    }

    public function findOrFailWithLock(int|string $id): ServiceChangeRequest
    {
        return ServiceChangeRequest::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function update(ServiceChangeRequest $serviceChangeRequest, array $data): ServiceChangeRequest
    {
        $serviceChangeRequest->update($data);

        return $serviceChangeRequest->fresh();
    }

    public function save(ServiceChangeRequest $serviceChangeRequest): ServiceChangeRequest
    {
        $serviceChangeRequest->save();

        return $serviceChangeRequest;
    }

    public function getOwnedRequests(
        int $userId,
        int $perPage,
        ?string $status = null,
        ?string $type = null,
        string $sortColumn = 'created_at',
        string $sortDirection = 'desc'
    ) {
        return ServiceChangeRequest::with(['requestedBy', 'reviewedBy'])
            ->where('requested_by', $userId)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderBy($sortColumn, $sortDirection)
            ->paginate($perPage);
    }
}
