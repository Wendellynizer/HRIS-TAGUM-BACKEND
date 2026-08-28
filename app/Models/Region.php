<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    use HasFactory;

    protected $table = 'yregion';

    protected $primaryKey = 'region_id';

    public $timestamps = false;

    protected $fillable = [
        'region_name',
        'region_description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'region_id' => 'integer',
        ];
    }

    public function provinces(): HasMany
    {
        return $this->hasMany(Province::class, 'region_id', 'region_id');
    }
}
