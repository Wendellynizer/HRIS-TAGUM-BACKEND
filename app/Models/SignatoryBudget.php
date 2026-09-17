<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SignatoryBudget extends Model
{
    protected $connection = 'prod_db';

    protected $table = 'libSignatoryBudget';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'FName',
        'Position',
    ];
}
