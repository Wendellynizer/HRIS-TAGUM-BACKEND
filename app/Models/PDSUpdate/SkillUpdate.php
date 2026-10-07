<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class SkillUpdate extends Model
{
    protected $table = 'tblPDSUpdatesSkills';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Controlno',
        'skill',
        'status',
        'Img',
        'remarks',
        'RequestDate',
    ];
}
