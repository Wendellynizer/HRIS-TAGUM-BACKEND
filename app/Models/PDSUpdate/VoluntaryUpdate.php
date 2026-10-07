<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class VoluntaryUpdate extends Model
{
    protected $table = 'tblPDSUpdatesVoluntary';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'controlno',
        'Orgname',
        'Datefrom',
        'Dateto',
        'Nohours',
        'Orgposition',
        'status',
        'Img',
        'remarks',
        'RequestDate',
    ];
}
