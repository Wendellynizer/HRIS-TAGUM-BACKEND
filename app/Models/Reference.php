<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reference extends Model
{
    protected $table = 'xReference';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'Names',
        'Address',
        'TelNo',
    ];
}
