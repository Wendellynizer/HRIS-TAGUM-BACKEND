<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class NonAcademicUpdate extends Model
{
    protected $table = 'tblPDSUpdatesNonAcademic';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Controlno',
        'NonAcademic',
        'status',
        'Img',
        'remarks',
        'RequestDate',
    ];
}
