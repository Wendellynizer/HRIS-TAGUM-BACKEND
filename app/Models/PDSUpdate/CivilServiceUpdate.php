<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class CivilServiceUpdate extends Model
{
    protected $table = 'tblPDSUpdatesCivilService';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'Codes',
        'CivilServe',
        'Dates',
        'Rates',
        'Place',
        'Lnumber',
        'Ldate',
        'status',
        'img',
        'remarks',
        'RequestDate',
    ];
}
