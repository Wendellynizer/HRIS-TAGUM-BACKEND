<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModuleAccess extends Model
{
    protected $table = 'libAccess';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'ordr',
        'mparent',
        'mkey',
        'mtext',
        'mimage',
        'tview',
        'tadd',
        'tedit',
        'tdelete',
        'tprint',
    ];
}
