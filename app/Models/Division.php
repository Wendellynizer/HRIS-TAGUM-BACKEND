<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Division extends Model
{
    protected $connection = 'prod_db';

    protected $table = 'yDivision';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'OffCodes',
        'Codes',
        'Descriptions',
        'Abbr',
    ];

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'OffCodes', 'Codes');
    }
}
