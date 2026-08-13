<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CivilService extends Model
{
    protected $table = 'xCivilService';

    protected $primaryKey = 'PMID';

    protected $fillable = [
        'ControlNo',
        'Codes',
        'CivilServe',
        'Dates',
        'Rates',
        'Place',
        'PMID',
        'LNumber',
        'LDate',
    ];
}
