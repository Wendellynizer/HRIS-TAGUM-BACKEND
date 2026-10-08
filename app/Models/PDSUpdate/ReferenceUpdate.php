<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class ReferenceUpdate extends Model
{
    protected $table = 'tblPDSUpdatesReference';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Controlno',
        'Name',
        'Address',
        'Telno',
        'status',
        'remarks',
        'img',
        'RequestDate',
    ];
}
