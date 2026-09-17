<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SignatoryAppointment extends Model
{
    protected $connection = 'prod_db';

    protected $table = 'libSignatoryAppointment';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Signatory1',
        'Position1',
        'Signatory2',
        'Position2',
        'Signatory3',
        'Position3',
        'Signatory4',
        'Position4',
    ];
}
