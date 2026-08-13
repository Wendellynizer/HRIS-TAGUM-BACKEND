<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Children extends Model
{
    protected $table = 'xChildren';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'ChildName',
        'BirthDate',
    ];
}
