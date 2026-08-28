<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Office extends Model
{
    use HasFactory;

    protected $table = 'yOffice';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'Codes',
        'Descriptions',
        'Abbr',
        'NCode',
        'Active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Active' => 'boolean',
        ];
    }
}
