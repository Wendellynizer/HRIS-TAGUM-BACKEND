<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Training extends Model
{
    protected $table = 'xTrainings';

    protected $primaryKey = 'PMID';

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
}
