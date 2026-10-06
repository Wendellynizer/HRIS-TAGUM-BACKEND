<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActiveEmployee extends Model
{
    protected $table = 'vwActive';

    protected $primaryKey = 'ControlNo';

    protected $keyType = 'string';

    public $timestamps = false;
}
