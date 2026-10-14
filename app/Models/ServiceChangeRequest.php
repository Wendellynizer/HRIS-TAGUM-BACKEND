<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\UpdateType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Traits\LogsActivity;

class ServiceChangeRequest extends Model
{
    use LogsActivity;

    protected $table = 'tblServiceChangeRequest';

    protected $fillable = [
        'control_no',
        'service_id',
        'type',
        'old_values',
        'new_values',
        'status',
        'remarks',
        'requested_by',
        'reviewed_by',
        'reviewed_at',
    ];

    public function personalInfo(): BelongsTo
    {
        return $this->belongsTo(PersonalInfo::class, 'control_no', 'ControlNo');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id', 'PMID');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(HrisUser::class, 'requested_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(HrisUser::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === ApprovalStatus::Pending;
    }

    protected function casts(): array
    {
        return [
            'type' => UpdateType::class,
            'status' => ApprovalStatus::class,
            'old_values' => 'array',
            'new_values' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Service Change Request')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName() ?? 'System User';
                $subject = $this->personalInfo?->getFullName() ?: $this->control_no;

                if ($eventName === 'created') {
                    return match ($this->type) {
                        UpdateType::Add => "User '{$actor}' submitted a service record creation request for '{$subject}'",
                        UpdateType::Edit => "User '{$actor}' submitted a service record update request for '{$subject}'",
                        UpdateType::Delete => "User '{$actor}' submitted a service record deletion request for '{$subject}'",
                        default => "User '{$actor}' submitted a service record creation request for '{$subject}'",
                    };
                }

                if ($eventName === 'updated') {
                    if ($this->wasChanged('status')) {
                        if ($this->status === ApprovalStatus::Accepted) {
                            return "User '{$actor}' approved the service record request for '{$subject}'";
                        }

                        if ($this->status === ApprovalStatus::Rejected) {
                            return "User '{$actor}' rejected the service record request for '{$subject}'";
                        }
                    }

                    return "User '{$actor}' updated the service record request for '{$subject}'";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' submitted a service record deletion request for '{$subject}'";
                }

                return "User '{$actor}' {$eventName} the service record request for '{$subject}'";
            });
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $typeLabel = $this->type?->value ?? 'change';

        if ($eventName === 'created') {
            $activity->event = 'request';
        } elseif ($eventName === 'updated' && $this->wasChanged('status')) {
            $statusValue = strtolower($this->status?->value ?? '');
            $activity->event = match ($statusValue) {
                'accepted' => 'accepted',
                'rejected' => 'rejected',
                'cancelled' => 'cancelled',
                default => $eventName,
            };
        } else {
            $activity->event = $eventName;
        }

        $properties = $activity->properties ? $activity->properties->toArray() : [];
        $properties['request_id'] = $this->id;
        $properties['control_no'] = $this->control_no;
        $properties['request_type'] = $typeLabel;
        $properties['status'] = $this->status?->value;
        $properties['remarks'] = $this->remarks;
        $properties['user_agent'] = request()->userAgent();
        $properties['ip'] = request()->ip();

        $activity->properties = collect($properties);
    }
}
