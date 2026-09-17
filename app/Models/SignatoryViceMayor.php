<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SignatoryViceMayor extends Model
{
    protected $connection = 'prod_db';

    protected $table = 'libSignatoryViceMayor';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'FName',
        'Position',
        'Signature',
    ];
}
