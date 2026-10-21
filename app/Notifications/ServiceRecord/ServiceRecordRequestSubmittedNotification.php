<?php

namespace App\Notifications\ServiceRecord;

use App\Models\ServiceChangeRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ServiceRecordRequestSubmittedNotification extends Notification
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
        $actorName = $this->request->requestedBy?->getFullName() ?? 'An admin';
        $employeeName = $this->request->personalInfo?->getFullName() ?: $this->request->control_no;
        $typeLabel = $this->request->type?->value ?? 'change';

        $baseUrl = rtrim((string) config('app.frontend_url'), '/');
        $url = "{$baseUrl}/request-status";

        return [
            'title' => 'New Service Record Request',
            'request_id' => (int) $this->request->id,
            'control_no' => $this->request->control_no,
            'employee_name' => $employeeName,
            'type' => $this->request->type?->value,
            'status' => $this->request->status?->value,
            'requested_by' => $this->request->requested_by ? (int) $this->request->requested_by : null,
            'requested_by_name' => $actorName,
            'message' => "User {$actorName} submitted a service record {$typeLabel} request for {$employeeName}.",
            'url' => $url,
        ];
    }
}
