<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class PicUpdate extends Model
{
    protected $table = 'tblPDSUpdatesPic';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'controlno',
        'img',
        'status',
        'remarks',
        'RequestDate',
    ];
}
