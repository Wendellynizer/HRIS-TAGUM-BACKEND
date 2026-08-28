<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Education extends Model
{
    use HasFactory;

    protected $table = 'yEducation';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'Codes',
        'Descriptions',
    ];
}
