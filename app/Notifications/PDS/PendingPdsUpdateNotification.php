<?php

namespace App\Notifications\PDS;

use App\Models\PersonalInfo;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PendingPdsUpdateNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $controlNo,
        public readonly ?PersonalInfo $employee = null,
        public readonly int $pendingCount = 1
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
        $employeeName = $this->employee?->getFullName() ?: $this->controlNo;
        $baseUrl = rtrim((string) config('app.frontend_url'), '/');
        $url = "{$baseUrl}/request-status/pds-requests/{$this->controlNo}";

        return [
            'title' => 'Pending PDS Update Request',
            'type' => 'pds_update',
            'control_no' => $this->controlNo,
            'employee_name' => $employeeName,
            'pending_count' => $this->pendingCount,
            'message' => "Pending PDS update request from {$employeeName}.",
            'url' => $url,
        ];
    }
}
