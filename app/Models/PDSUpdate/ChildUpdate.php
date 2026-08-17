<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class ChildUpdate extends Model
{
    protected $table = 'tblPDSUpdatesChild';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'ID',
        'Controlno',
        'ChildName',
        'Birthdate',
        'type',
        'status',
        'img',
        'RequestDate',
        'remarks',
    ];

    protected $casts = [
        'Birthdate' => 'date',
        'RequestDate' => 'date',
    ];
}
