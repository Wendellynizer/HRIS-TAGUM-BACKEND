<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SignatoryAccountant extends Model
{
    protected $connection = 'prod_db';

    protected $table = 'libSignatoryAcctg';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'FName',
        'Position',
    ];
}
