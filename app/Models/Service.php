<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Service extends Model
{
    protected $table = 'xService';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'FromDate',
        'ToData',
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
        'SepData',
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

    public function personalInfo(): BelongsTo
    {
        return $this->belongsTo(PersonalInfo::class, 'ControlNo', 'ControlNo');
    }
}
