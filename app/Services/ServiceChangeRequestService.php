<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\UpdateType;
use App\Models\PersonalInfo;
use App\Models\Service;
use App\Models\ServiceChangeRequest;
use App\Repositories\ServiceChangeRequestRepository;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ServiceChangeRequestService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private ServiceChangeRequestRepository $serviceChangeRequestRepository
    ) {}

    public function createAddRequest(PersonalInfo $employee, array $data): ServiceChangeRequest
    {
        $this->ensureNoPendingRequest($employee->ControlNo);

        $newRequest = $this->serviceChangeRequestRepository->create([
            'control_no' => $employee->ControlNo,
            'service_id' => null,
            'type' => UpdateType::Add,
            'old_values' => null,
            'new_values' => [...$data, 'ControlNo' => $employee->ControlNo],
            'status' => ApprovalStatus::Pending,
            // 'requested_by' => auth()->id(),
            // 'reviewed_by' => null,
            // 'reviewed_at' => null,
        ]);

        // notify admin

        return $newRequest;
    }

    public function createUpdateRequest(Service $service, array $data): ServiceChangeRequest
    {
        $this->ensureNoPendingRequest($service->ControlNo);

        $newRequest = $this->serviceChangeRequestRepository->create([
            'control_no' => $service->ControlNo,
            'service_id' => $service->PMID,
            'type' => UpdateType::Edit,
            'old_values' => array_intersect_key($service->getAttributes(), $data),
            'new_values' => [...$data],
            'status' => ApprovalStatus::Pending,
            // 'requested_by' => auth()->id(),
            // 'reviewed_by' => null,
            // 'reviewed_at' => null,
        ]);

        // notify admin

        return $newRequest;
    }

    public function createDeleteRequest(Service $service): ServiceChangeRequest
    {
        $this->ensureNoPendingRequest($service->ControlNo);

        $newRequest = $this->serviceChangeRequestRepository->create([
            'control_no' => $service->ControlNo,
            'service_id' => $service->PMID,
            'type' => UpdateType::Delete,
            'old_values' => $service->getAttributes(),
            'new_values' => null,
            'status' => ApprovalStatus::Pending,
            // 'requested_by' => auth()->id(),
            // 'reviewed_by' => null,
            // 'reviewed_at' => null,
        ]);

        // notify admin

        return $newRequest;
    }

    public function cancelRequest(ServiceChangeRequest $request)
    {
        //
    }

    public function hasPendingRequest(string $controlNo): bool
    {
        return $this->serviceChangeRequestRepository->getCurrentPendingRequest($controlNo) !== null;
    }

    private function ensureNoPendingRequest(string $controlNo): void
    {
        if ($this->hasPendingRequest($controlNo)) {
            throw new UnprocessableEntityHttpException('You have a pending service record request.');
        }
    }
}
