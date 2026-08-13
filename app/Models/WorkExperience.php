<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkExperience extends Model
{
    protected $table = 'xExperience';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'CONTROLNO',
        'WFrom',
        'WTo',
        'WPosition',
        'WCompany',
        'WSalary',
        'WGrade',
        'Status',
        'WGov',
    ];
}
