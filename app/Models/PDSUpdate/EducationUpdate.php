<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class EducationUpdate extends Model
{
    protected $table = 'tblPDSUpdatesEducation';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'codes',
        'ControlNo',
        'DateAttend',
        'Education',
        'From',
        'Graduated',
        'Honors',
        'NumUnits',
        'Orders',
        'School',
        'To',
        'YearLevel',
        'yeargraduated',
        'status',
        'remarks',
        'img',
        'Degree',
        'RequestDate',
    ];
}
