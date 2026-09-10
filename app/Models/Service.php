<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

class Service extends Model
{
    protected $table = 'xService';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'FromDate',
        'ToDate',
        'DesigCode',
        'Designation',
        'StatCode',
        'Status',
        'OffCode',
        'Office',
        'BranCode',
        'Branch',
        'LVRemarks',
        'RateDay',
        'RateMon',
        'RateYear',
        'SepDate',
        'SepCause',
        'AppCode',
        'DivCode',
        'Divisions',
        'SecCode',
        'Sections',
        'PlantCode',
        'Renew',
        'Grades',
        'Steps',
        'Charges',
    ];

    #[Override]
    public function casts(): array
    {
        return [
            'FromDate' => 'date:Y-m-d',
            'ToDate' => 'date:Y-m-d',
            'SepDate' => 'date:Y-m-d',
            'RateDay' => 'decimal:2',
            'RateMon' => 'decimal:2',
            'RateYear' => 'decimal:2',
        ];
    }

    public function personalInfo(): BelongsTo
    {
        return $this->belongsTo(PersonalInfo::class, 'ControlNo', 'ControlNo');
    }
}
