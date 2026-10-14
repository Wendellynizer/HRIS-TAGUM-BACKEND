<?php

namespace App\Http\Resources;

use App\Models\Activity;
use App\Models\HrisUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Activity
 */
class ActivityLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $causer = $this->causer;
        $causerData = null;

        if ($causer instanceof HrisUser) {
            $causerData = [
                // 'id' => $causer->id,
                // 'control_no' => $causer->control_no,
                'username' => $causer->username,
                'name' => $causer->getFullName(),
                'role' => $causer->role?->value,
            ];
        } elseif ($causer) {
            $causerData = [
                'id' => $causer->getKey(),
                'type' => get_class($causer),
            ];
        }

        return [
            'id' => $this->id,
            'log_name' => $this->log_name,
            'description' => $this->description,
            'event' => $this->event,
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            'causer' => $causerData,
            'properties' => $this->properties,
            'batch_uuid' => $this->batch_uuid,
            'ip' => $this->properties['ip'] ?? null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
