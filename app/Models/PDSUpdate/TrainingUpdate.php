<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class TrainingUpdate extends Model
{
    protected $table = 'tblPDSUpdatesTrainings';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Controlno',
        'Training',
        'Dates',
        'NumHours',
        'Conductor',
        'Datefrom',
        'Dateto',
        'type',
        'img',
        'status',
        'remarks',
        'RequestDate',
    ];
}
