<?php

namespace App\Models\PDSUpdate;

use App\Enums\ApprovalStatus;
use App\Enums\UpdateType;
use Illuminate\Database\Eloquent\Model;

class PersonalInfoUpdate extends Model
{
    protected $table = 'tblPDSUpdates';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'type',
        'col',
        'label',
        'Dfrom',
        'Dto',
        'status',
        'sessionID',
        'remarks',
        'RequestDate',
    ];

    protected function casts(): array
    {
        return [
            'type' => UpdateType::class,
            'status' => ApprovalStatus::class,
            'RequestDate' => 'date',
        ];
    }
}
