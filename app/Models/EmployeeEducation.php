<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeEducation extends Model
{
    protected $table = 'xEducation';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'Education',
        'School',
        'Codes',
        'Degree',
        'NumUnits',
        'YearLevel',
        'DateAttend',
        'Honors',
        'Graduated',
        'Orders',
    ];
}
