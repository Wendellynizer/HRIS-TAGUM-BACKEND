<?php

namespace App\Http\Controllers;

use App\Constants\Constants;
use App\Enums\ApprovalStatus;
use App\Enums\UpdateType;
use App\Http\Requests\ServiceRecord\StoreServiceRequest;
use App\Http\Requests\ServiceRecord\UpdateServiceRequest;
use App\Http\Resources\ServiceRecord\ServiceChangeRequestResource;
use App\Models\PersonalInfo;
use App\Models\Service;
use App\Models\ServiceChangeRequest;
use App\Services\ServiceChangeRequestService;
use App\Services\ServiceRecordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ServiceChangeRequestController extends Controller
{
    public function __construct(
        private readonly ServiceChangeRequestService $service
    ) {}

    /**
     * change-request.list
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->input('perPage', Constants::RECORDS_PER_PAGE)));

        $sortBy = $request->input('sortBy', 'created_at');
        $sortColumn = match (strtolower((string) $sortBy)) {
            'control_no', 'controlno' => 'control_no',
            'status' => 'status',
            'type' => 'type',
            'updated_at' => 'updated_at',
            default => 'created_at',
        };

        $sortDirection = strtolower((string) $request->input('sortDirection', 'desc'));
        $sortDirection = in_array($sortDirection, ['asc', 'desc'], true) ? $sortDirection : 'desc';

        $requests = ServiceChangeRequest::query()
            ->when($request->filled('status'), function ($q) use ($request) {
                $statusInput = strtoupper((string) $request->input('status'));
                $status = ApprovalStatus::tryFrom($statusInput)?->value ?? $request->input('status');
                $q->where('status', $status);
            })
            ->when($request->filled('type'), function ($q) use ($request) {
                $typeInput = ucfirst(strtolower((string) $request->input('type')));
                $type = UpdateType::tryFrom($typeInput)?->value ?? $request->input('type');
                $q->where('type', $type);
            })
            ->when($request->filled('control_no'), fn ($q) => $q->where('control_no', $request->input('control_no')))
            ->orderBy($sortColumn, $sortDirection)
            ->paginate($perPage)
            ->through(fn ($item) => ServiceChangeRequestResource::make($item));

        return response()->json($requests);
    }

    /**
     * change-request.request-add
     */
    public function requestAdd(PersonalInfo $employee, StoreServiceRequest $request): JsonResponse
    {
        $createdRequest = $this->service->createAddRequest($employee, $request->validatedMappedData());

        return response()->json([
            'success' => true,
            'message' => 'New service record request has been submitted.',
            'data' => ServiceChangeRequestResource::make($createdRequest),
        ], Response::HTTP_CREATED);
    }

    /**
     * change-request.show
     */
    public function show(ServiceChangeRequest $serviceChangeRequest): JsonResponse
    {
        $serviceChangeRequest->loadMissing(['personalInfo', 'service']);

        return response()->json([
            'success' => true,
            'data' => ServiceChangeRequestResource::make($serviceChangeRequest),
        ]);
    }

    /**
     * change-request.request-update
     */
    public function requestUpdate(Service $service, UpdateServiceRequest $request): JsonResponse
    {
        $createdRequest = $this->service->createUpdateRequest($service, $request->validatedMappedData());

        return response()->json([
            'success' => true,
            'message' => 'Service record update request has been submitted.',
            'data' => ServiceChangeRequestResource::make($createdRequest),
        ], Response::HTTP_CREATED);
    }

    /**
     * change-request.request-delete
     */
    public function requestDelete(Service $service): JsonResponse
    {
        $createdRequest = $this->service->createDeleteRequest($service);

        return response()->json([
            'success' => true,
            'message' => 'Service record delete request has been submitted.',
            'data' => ServiceChangeRequestResource::make($createdRequest),
        ], Response::HTTP_CREATED);
    }

    /**
     * change-request.approve
     */
    public function approve(
        ServiceChangeRequest $serviceChangeRequest,
        ServiceRecordService $serviceRecordService
    ): JsonResponse {
        if ($serviceChangeRequest->status !== ApprovalStatus::Pending && $serviceChangeRequest->status !== ApprovalStatus::Pending->value) {
            throw new UnprocessableEntityHttpException('This request has already been processed.');
        }

        DB::transaction(function () use (&$serviceChangeRequest, $serviceRecordService) {
            $serviceChangeRequest = ServiceChangeRequest::query()
                ->whereKey($serviceChangeRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($serviceChangeRequest->status !== ApprovalStatus::Pending && $serviceChangeRequest->status !== ApprovalStatus::Pending->value) {
                throw new UnprocessableEntityHttpException('This request has already been processed.');
            }

            $type = $serviceChangeRequest->type instanceof UpdateType
                ? $serviceChangeRequest->type
                : UpdateType::tryFrom((string) $serviceChangeRequest->type);

            match ($type) {
                UpdateType::Add => (function () use ($serviceChangeRequest, $serviceRecordService) {
                    $service = $serviceRecordService->createServiceRecord(
                        $serviceChangeRequest->control_no,
                        $serviceChangeRequest->new_values
                    );
                    $serviceChangeRequest->service_id = $service->PMID;
                })(),

                UpdateType::Edit => (function () use ($serviceChangeRequest, $serviceRecordService) {
                    $service = Service::findOrFail($serviceChangeRequest->service_id);
                    $serviceRecordService->updateServiceRecord($service, $serviceChangeRequest->new_values);
                })(),

                UpdateType::Delete => (function () use ($serviceChangeRequest, $serviceRecordService) {
                    $service = Service::findOrFail($serviceChangeRequest->service_id);
                    $serviceChangeRequest->service_id = null;
                    $serviceRecordService->deleteServiceRecord($service);
                })(),

                default => throw new \InvalidArgumentException('Invalid request type.'),
            };

            $serviceChangeRequest->status = ApprovalStatus::Accepted;
            $serviceChangeRequest->reviewed_by = auth()->id();
            $serviceChangeRequest->reviewed_at = now();

            $serviceChangeRequest->save();
        });

        return response()->json([
            'success' => true,
            'message' => 'Service Record change request approved successfully.',
            'data' => ServiceChangeRequestResource::make($serviceChangeRequest),
        ], Response::HTTP_OK);
    }

    /**
     * change-request.reject
     */
    public function reject(Request $request, ServiceChangeRequest $serviceChangeRequest): JsonResponse
    {
        $validated = $request->validate(['remarks' => ['nullable', 'string', 'max:255']]);

        if ($serviceChangeRequest->status !== ApprovalStatus::Pending && $serviceChangeRequest->status !== ApprovalStatus::Pending->value) {
            throw new UnprocessableEntityHttpException('This request has already been processed.');
        }

        $serviceChangeRequest->update([
            'status' => ApprovalStatus::Rejected,
            'remarks' => $validated['remarks'] ?? null,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Service Record change request rejected successfully.',
            'data' => ServiceChangeRequestResource::make($serviceChangeRequest),
        ], Response::HTTP_OK);
    }

    public function getOwnedRequests()
    {
        //
    }
}
