<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CivilService extends Model
{
    use HasFactory;

    protected $table = 'yCivilService';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'Codes',
        'Descriptions',
    ];
}
