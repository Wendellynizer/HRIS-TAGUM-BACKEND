<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Education extends Model
{
    protected $table = 'xEducation';

    protected $primaryKey = 'PM ID';

    protected $fillable = [
        'ControlNo',
        'School',
        'Codes',
        'Degree',
        'NumUnits',
        'YearLevel',
        'DateAttended',
        'Honors',
        'Graduated',
        'Orders'
    ];
}
