<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\UpdateType;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\HrisUser;
use App\Models\PersonalInfo;
use App\Models\Service;
use App\Models\ServiceChangeRequest;
use App\Notifications\ServiceRecord\ServiceRecordRequestApprovedNotification;
use App\Notifications\ServiceRecord\ServiceRecordRequestRejectedNotification;
use App\Notifications\ServiceRecord\ServiceRecordRequestSubmittedNotification;
use App\Repositories\ServiceChangeRequestRepository;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationFacade;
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
            $this->notifySuperAdmins($newRequest);

            return $newRequest;
        });
    }

    public function createUpdateRequest(Service $service, array $data): ServiceChangeRequest
    {
        return DB::transaction(function () use ($service, $data) {
            $this->ensureNoPendingForService($service->PMID);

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
            $this->notifySuperAdmins($newRequest);

            return $newRequest;
        });
    }

    public function createDeleteRequest(Service $service): ServiceChangeRequest
    {
        return DB::transaction(function () use ($service) {
            $this->ensureNoPendingForService($service->PMID);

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
            $this->notifySuperAdmins($newRequest);

            return $newRequest;
        });
    }

    public function cancelRequest(ServiceChangeRequest $request, ?int $userId = null): ServiceChangeRequest
    {
        $userId ??= auth()->id();

        if (! $request->isPending()) {
            throw new UnprocessableEntityHttpException('Only pending requests can be cancelled.');
        }

        if ($request->requested_by !== $userId && ! auth()->user()?->isSuperAdmin()) {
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

            $lockedRequest->status = ApprovalStatus::Accepted;
            $lockedRequest->reviewed_by = $reviewerId;
            $lockedRequest->reviewed_at = now();
            $this->serviceChangeRequestRepository->save($lockedRequest);

            match ($lockedRequest->type) {
                UpdateType::Add => $this->applyAdd($lockedRequest),
                UpdateType::Edit => $this->applyEdit($lockedRequest),
                UpdateType::Delete => $this->applyDelete($lockedRequest),
            };

            if ($lockedRequest->isDirty()) {
                $lockedRequest->saveQuietly();
            }

            $this->notifyRequester($lockedRequest, new ServiceRecordRequestApprovedNotification($lockedRequest));

            return $lockedRequest;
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

            $rejectedRequest = $this->serviceChangeRequestRepository->update($lockedRequest, [
                'status' => ApprovalStatus::Rejected,
                'remarks' => $remarks,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            $this->notifyRequester($rejectedRequest, new ServiceRecordRequestRejectedNotification($rejectedRequest));

            return $rejectedRequest;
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
        $this->serviceRecordService->deleteServiceRecord($service, $request->getKey());
    }

    public function hasPendingForService(int|string $serviceId): bool
    {
        return $this->serviceChangeRequestRepository->hasPendingForService($serviceId);
    }

    private function ensureNoPendingForService(int|string $serviceId): void
    {
        if ($this->hasPendingForService($serviceId)) {
            throw new UnprocessableEntityHttpException('This service record has a pending change request.');
        }
    }

    private function notifySuperAdmins(ServiceChangeRequest $request): void
    {
        $superAdmins = HrisUser::query()
            ->where('role', UserType::SuperAdmin)
            ->where('status', UserStatus::Active)
            ->get();

        if ($superAdmins->isEmpty()) {
            $superAdmins = HrisUser::query()
                ->where('role', UserType::SuperAdmin)
                ->get();
        }

        if ($superAdmins->isNotEmpty()) {
            $request->loadMissing(['requestedBy', 'personalInfo']);
            NotificationFacade::send($superAdmins, new ServiceRecordRequestSubmittedNotification($request));
        }
    }

    private function notifyRequester(ServiceChangeRequest $request, Notification $notification): void
    {
        if (! $request->requested_by) {
            return;
        }

        $requester = $request->requestedBy ?? HrisUser::find($request->requested_by);

        if ($requester) {
            $request->loadMissing(['reviewedBy', 'personalInfo']);
            $requester->notify($notification);
        }
    }
}
