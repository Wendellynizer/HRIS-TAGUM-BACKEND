<?php

namespace App\Repositories;

use App\Enums\ApprovalStatus;
use App\Models\ServiceChangeRequest;

class ServiceChangeRequestRepository
{
    public function create(array $data)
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
}
