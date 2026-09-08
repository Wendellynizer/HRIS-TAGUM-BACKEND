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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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
            ->with(['requestedBy', 'reviewedBy'])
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
        $createdRequest->loadMissing(['requestedBy', 'reviewedBy']);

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
        $serviceChangeRequest->loadMissing(['requestedBy', 'reviewedBy']);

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
        $createdRequest->loadMissing(['requestedBy', 'reviewedBy']);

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
        $createdRequest->loadMissing(['requestedBy', 'reviewedBy']);

        return response()->json([
            'success' => true,
            'message' => 'Service record delete request has been submitted.',
            'data' => ServiceChangeRequestResource::make($createdRequest),
        ], Response::HTTP_CREATED);
    }

    /**
     * change-request.approve
     */
    public function approve(ServiceChangeRequest $serviceChangeRequest): JsonResponse
    {
        $approvedRequest = $this->service->approve($serviceChangeRequest);
        $approvedRequest->loadMissing(['requestedBy', 'reviewedBy']);

        return response()->json([
            'success' => true,
            'message' => 'Service Record change request approved successfully.',
            'data' => ServiceChangeRequestResource::make($approvedRequest),
        ], Response::HTTP_OK);
    }

    /**
     * change-request.reject
     */
    public function reject(Request $request, ServiceChangeRequest $serviceChangeRequest): JsonResponse
    {
        $validated = $request->validate(['remarks' => ['nullable', 'string', 'max:255']]);

        $rejectedRequest = $this->service->reject(
            $serviceChangeRequest,
            $validated['remarks'] ?? null
        );
        $rejectedRequest->loadMissing(['requestedBy', 'reviewedBy']);

        return response()->json([
            'success' => true,
            'message' => 'Service Record change request rejected successfully.',
            'data' => ServiceChangeRequestResource::make($rejectedRequest),
        ], Response::HTTP_OK);
    }

    /**
     * change-request.owned
     */
    public function getOwnedRequests(Request $request): JsonResponse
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

        $status = null;
        if ($request->filled('status')) {
            $statusInput = strtoupper((string) $request->input('status'));
            $status = ApprovalStatus::tryFrom($statusInput)?->value ?? $request->input('status');
        }

        $type = null;
        if ($request->filled('type')) {
            $typeInput = ucfirst(strtolower((string) $request->input('type')));
            $type = UpdateType::tryFrom($typeInput)?->value ?? $request->input('type');
        }

        $requests = $this->service->getOwnedRequests(
            auth()->id(),
            $perPage,
            $status,
            $type,
            $sortColumn,
            $sortDirection
        );

        return response()->json($requests->through(fn ($item) => ServiceChangeRequestResource::make($item)));
    }

    /**
     * change-request.cancel (prepared - not yet routed)
     */
    public function cancel(ServiceChangeRequest $serviceChangeRequest): JsonResponse
    {
        $cancelledRequest = $this->service->cancelRequest($serviceChangeRequest);

        return response()->json([
            'success' => true,
            'message' => 'Service Record change request cancelled successfully.',
            'data' => ServiceChangeRequestResource::make($cancelledRequest),
        ], Response::HTTP_OK);
    }
}
