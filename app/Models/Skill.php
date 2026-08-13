<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Skill extends Model
{
    protected $table = 'xSkills';

    protected $primaryKey = 'ID';

    protected $fillable = [
        'ControlNo',
        'Skills',
    ];
}
