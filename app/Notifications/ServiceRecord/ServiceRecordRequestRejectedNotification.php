<?php

namespace App\Notifications\ServiceRecord;

use App\Models\ServiceChangeRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ServiceRecordRequestRejectedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly ServiceChangeRequest $request
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $reviewerName = $this->request->reviewedBy?->getFullName() ?? 'Superadmin';
        $employeeName = $this->request->personalInfo?->getFullName() ?: $this->request->control_no;
        $typeLabel = $this->request->type?->value ?? 'change';
        $remarks = $this->request->remarks ? " Remarks: {$this->request->remarks}" : '';

        $baseUrl = rtrim((string) config('app.frontend_url'), '/');
        $url = "{$baseUrl}/request-status";

        return [
            'title' => 'Service Record Request Rejected',
            'request_id' => (int) $this->request->id,
            'control_no' => $this->request->control_no,
            'employee_name' => $employeeName,
            'type' => $this->request->type?->value,
            'status' => $this->request->status?->value,
            'reviewed_by' => $this->request->reviewed_by ? (int) $this->request->reviewed_by : null,
            'reviewed_by_name' => $reviewerName,
            'remarks' => $this->request->remarks,
            'message' => "User {$reviewerName} rejected your service record {$typeLabel} request for {$employeeName}.{$remarks}",
            'url' => $url,
        ];
    }
}
