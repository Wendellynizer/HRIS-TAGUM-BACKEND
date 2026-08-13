<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NGO extends Model
{
    protected $table = 'xNGO';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'CONTROLNO',
        'OrgName',
        'DateFrom',
        'DateTo',
        'NoHours',
        'OrgPosition',
    ];
}
