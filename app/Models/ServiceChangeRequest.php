<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\UpdateType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceChangeRequest extends Model
{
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
}
