<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Unit extends Model
{
    protected $connection = 'prod_db';

    protected $table = 'yUnit';

    protected $primaryKey = 'PMID';

    public $timestamps = false;

    protected $fillable = [
        'OffCodes',
        'DivCodes',
        'SecCodes',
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

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'SecCodes', 'Codes');
    }
}
