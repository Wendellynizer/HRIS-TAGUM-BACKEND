<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\UpdateType;
use App\Enums\User\UserType;
use App\Models\PersonalInfo;
use App\Models\Service;
use App\Models\ServiceChangeRequest;
use App\Repositories\ServiceChangeRequestRepository;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ServiceChangeRequestService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private readonly ServiceChangeRequestRepository $serviceChangeRequestRepository,
        private readonly ServiceRecordService $serviceRecordService,
    ) {}

    public function createAddRequest(PersonalInfo $employee, array $data): ServiceChangeRequest
    {
        return DB::transaction(function () use ($employee, $data) {
            $this->ensureNoPendingRequest($employee->ControlNo);

            $newRequest = $this->serviceChangeRequestRepository->create([
                'control_no' => $employee->ControlNo,
                'service_id' => null,
                'type' => UpdateType::Add,
                'old_values' => null,
                'new_values' => [...$data, 'ControlNo' => $employee->ControlNo],
                'status' => ApprovalStatus::Pending,
                'requested_by' => auth()->id(),
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            // notify admin

            return $newRequest;
        });
    }

    public function createUpdateRequest(Service $service, array $data): ServiceChangeRequest
    {
        return DB::transaction(function () use ($service, $data) {
            $this->ensureNoPendingRequest($service->ControlNo);

            $newRequest = $this->serviceChangeRequestRepository->create([
                'control_no' => $service->ControlNo,
                'service_id' => $service->PMID,
                'type' => UpdateType::Edit,
                'old_values' => array_intersect_key($service->getAttributes(), $data),
                'new_values' => [...$data],
                'status' => ApprovalStatus::Pending,
                'requested_by' => auth()->id(),
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            // notify admin

            return $newRequest;
        });
    }

    public function createDeleteRequest(Service $service): ServiceChangeRequest
    {
        return DB::transaction(function () use ($service) {
            $this->ensureNoPendingRequest($service->ControlNo);

            $newRequest = $this->serviceChangeRequestRepository->create([
                'control_no' => $service->ControlNo,
                'service_id' => $service->PMID,
                'type' => UpdateType::Delete,
                'old_values' => $service->getAttributes(),
                'new_values' => null,
                'status' => ApprovalStatus::Pending,
                'requested_by' => auth()->id(),
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            // notify admin

            return $newRequest;
        });
    }

    public function cancelRequest(ServiceChangeRequest $request, ?int $userId = null): ServiceChangeRequest
    {
        $userId ??= auth()->id();

        if (! $request->isPending()) {
            throw new UnprocessableEntityHttpException('Only pending requests can be cancelled.');
        }

        if ($request->requested_by !== $userId && ! auth()->user()?->hasRole(UserType::SuperAdmin)) {
            throw new AccessDeniedHttpException('You are not authorized to cancel this request.');
        }

        return DB::transaction(function () use ($request, $userId) {
            $lockedRequest = $this->serviceChangeRequestRepository->findOrFailWithLock($request->getKey());

            if (! $lockedRequest->isPending()) {
                throw new UnprocessableEntityHttpException('Only pending requests can be cancelled.');
            }

            return $this->serviceChangeRequestRepository->update($lockedRequest, [
                'status' => ApprovalStatus::Rejected,
                'remarks' => 'Request cancelled by submitter.',
                'reviewed_by' => $userId,
                'reviewed_at' => now(),
            ]);
        });
    }

    public function getOwnedRequests(
        int $userId,
        int $perPage,
        ?string $status = null,
        ?string $type = null,
        string $sortColumn = 'created_at',
        string $sortDirection = 'desc'
    ) {
        return $this->serviceChangeRequestRepository->getOwnedRequests(
            $userId,
            $perPage,
            $status,
            $type,
            $sortColumn,
            $sortDirection
        );
    }

    public function approve(ServiceChangeRequest $serviceChangeRequest, ?int $reviewerId = null): ServiceChangeRequest
    {
        if (! $serviceChangeRequest->isPending()) {
            throw new UnprocessableEntityHttpException('This request has already been processed.');
        }

        $reviewerId ??= auth()->id();

        return DB::transaction(function () use ($serviceChangeRequest, $reviewerId) {
            $lockedRequest = $this->serviceChangeRequestRepository->findOrFailWithLock($serviceChangeRequest->getKey());

            if (! $lockedRequest->isPending()) {
                throw new UnprocessableEntityHttpException('This request has already been processed.');
            }

            match ($lockedRequest->type) {
                UpdateType::Add => $this->applyAdd($lockedRequest),
                UpdateType::Edit => $this->applyEdit($lockedRequest),
                UpdateType::Delete => $this->applyDelete($lockedRequest),
            };

            $lockedRequest->status = ApprovalStatus::Accepted;
            $lockedRequest->reviewed_by = $reviewerId;
            $lockedRequest->reviewed_at = now();

            return $this->serviceChangeRequestRepository->save($lockedRequest);
        });
    }

    public function reject(ServiceChangeRequest $serviceChangeRequest, ?string $remarks = null, ?int $reviewerId = null): ServiceChangeRequest
    {
        if (! $serviceChangeRequest->isPending()) {
            throw new UnprocessableEntityHttpException('This request has already been processed.');
        }

        $reviewerId ??= auth()->id();

        return DB::transaction(function () use ($serviceChangeRequest, $remarks, $reviewerId) {
            $lockedRequest = $this->serviceChangeRequestRepository->findOrFailWithLock($serviceChangeRequest->getKey());

            if (! $lockedRequest->isPending()) {
                throw new UnprocessableEntityHttpException('This request has already been processed.');
            }

            return $this->serviceChangeRequestRepository->update($lockedRequest, [
                'status' => ApprovalStatus::Rejected,
                'remarks' => $remarks,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);
        });
    }

    private function applyAdd(ServiceChangeRequest $request): void
    {
        $service = $this->serviceRecordService->createServiceRecord(
            $request->control_no,
            $request->new_values
        );
        $request->service_id = $service->PMID;
    }

    private function applyEdit(ServiceChangeRequest $request): void
    {
        if (! $request->service_id) {
            throw new UnprocessableEntityHttpException('Target service record no longer exists.');
        }

        $service = $this->serviceRecordService->findServiceRecordIfExists($request->service_id);
        if (! $service) {
            throw new UnprocessableEntityHttpException('Target service record no longer exists.');
        }

        $this->serviceRecordService->updateServiceRecord($service, $request->new_values);
    }

    private function applyDelete(ServiceChangeRequest $request): void
    {
        if (! $request->service_id) {
            throw new UnprocessableEntityHttpException('Target service record no longer exists.');
        }

        $service = $this->serviceRecordService->findServiceRecordIfExists($request->service_id);
        if (! $service) {
            throw new UnprocessableEntityHttpException('Target service record no longer exists.');
        }

        $request->service_id = null;
        $this->serviceChangeRequestRepository->save($request);
        $this->serviceRecordService->deleteServiceRecord($service);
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
