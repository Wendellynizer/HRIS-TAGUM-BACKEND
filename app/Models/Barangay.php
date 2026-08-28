<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Barangay extends Model
{
    use HasFactory;

    protected $table = 'ybarangay';

    protected $primaryKey = 'barangay_id';

    public $timestamps = false;

    protected $fillable = [
        'municipality_id',
        'barangay_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'barangay_id' => 'integer',
            'municipality_id' => 'integer',
        ];
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'municipality_id', 'municipality_id');
    }
}
