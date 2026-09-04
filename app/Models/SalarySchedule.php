<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalarySchedule extends Model
{
    protected $connection = 'prod_db';

    protected $table = 'tblSalarySchedule';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Status',
        'Grade',
        'Steps',
        'Salary',
    ];
}
