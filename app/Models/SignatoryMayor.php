<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SignatoryMayor extends Model
{
    protected $connection = 'prod_db';

    protected $table = 'libSignatoryMayor';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'FName',
        'Position',
        'Signature',
    ];
}
