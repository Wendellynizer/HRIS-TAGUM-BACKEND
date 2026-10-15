<?php

namespace App\Models\PDSUpdate;

use Illuminate\Database\Eloquent\Model;

class OrganizationUpdate extends Model
{
    protected $table = 'tblPDSUpdatesOrganization';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Controlno',
        'Organization',
        'status',
        'Img',
        'remarks',
        'RequestDate',
    ];
}
