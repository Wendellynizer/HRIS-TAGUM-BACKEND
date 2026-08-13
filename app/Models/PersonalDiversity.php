<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersonalDiversity extends Model
{
    protected $table = 'xPersonalDiversity';

    public $timestamps = false;

    protected $fillable = [
        'controlno',
        'Religion',
        'ethnicity',
        'indigenousGroup',
        'PWD',
        'SoloParent',
    ];
}
