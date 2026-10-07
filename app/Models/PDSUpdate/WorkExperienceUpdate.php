<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class WorkExperienceUpdate extends Model
{
    protected $table = 'tblPDSUpdatesWorkExperience';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'controlno',
        'Wfrom',
        'Wto',
        'Wposition',
        'Wcompany',
        'Wsalary',
        'Wgrade',
        'wstatus',
        'Wgov',
        'status',
        'img',
        'remarks',
        'RequestDate',
    ];
}
