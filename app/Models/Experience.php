<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Experience extends Model
{
    protected $table = 'xExperience';

    protected $primaryKey = 'ID';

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
