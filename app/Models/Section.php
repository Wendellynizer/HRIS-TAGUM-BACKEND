<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Section extends Model
{
    protected $connection = 'prod_db';

    protected $table = 'ySection';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'OffCodes',
        'DivCodes',
        'Codes',
        'Descriptions',
        'Abbr',
    ];

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'OffCodes', 'Codes');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'DivCodes', 'Codes');
    }
}
