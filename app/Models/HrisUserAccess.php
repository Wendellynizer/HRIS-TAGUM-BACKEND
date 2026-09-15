<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrisUserAccess extends Model
{
    protected $table = 'tblHrisUserAccess';

    protected $fillable = [
        'module_id',
        'user_id',
        'tview',
        'tadd',
        'tedit',
        'tdelete',
        'tprint',
    ];

    protected function casts(): array
    {
        return [
            'tview' => 'boolean',
            'tadd' => 'boolean',
            'tedit' => 'boolean',
            'tdelete' => 'boolean',
            'tprint' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(HrisUser::class, 'user_id', 'id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(ModuleAccess::class, 'module_id', 'id');
    }
}
