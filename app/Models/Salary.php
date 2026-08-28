<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Salary extends Model
{
    use HasFactory;

    protected $table = 'ySalary';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'Grade',
        'Step',
        'Rate',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Step' => 'integer',
            'Rate' => 'float',
        ];
    }
}
