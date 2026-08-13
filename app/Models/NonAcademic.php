<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NonAcademic extends Model
{
    protected $table = 'xNonAcademic';

    protected $primaryKey = 'ID';

    protected $fillable = [
        'ControlNo',
        'NonAcademic',
    ];
}
