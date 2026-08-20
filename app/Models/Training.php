<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Training extends Model
{
    protected $table = 'xTrainings';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'Training',
        'Dates',
        'NumHours',
        'Conductor',
        'DateFrom',
        'DateTo',
        'type',
    ];

    public function personalInfo(): BelongsTo
    {
        return $this->belongsTo(PersonalInfo::class, 'ControlNo', 'ControlNo');
    }
}
