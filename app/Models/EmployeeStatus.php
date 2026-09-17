<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeStatus extends Model
{
    protected $connection = 'prod_db';

    protected $table = 'yStatus';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'Codes',
        'Descriptions',
    ];

    public function designations(): HasMany
    {
        return $this->hasMany(Designation::class, 'Status', 'Descriptions');
    }
}
