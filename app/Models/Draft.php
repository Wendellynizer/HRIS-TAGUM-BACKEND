<?php

namespace App\Models;

use App\Enums\DraftModule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Draft extends Model
{
    use HasFactory;

    protected $table = 'tblHrisDraft';

    protected $fillable = [
        'module',
        'title',
        'payload',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'module' => DraftModule::class,
            'payload' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(HrisUser::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(HrisUser::class, 'updated_by');
    }

    public function scopeForModule(Builder $query, DraftModule|string $module): Builder
    {
        $value = $module instanceof DraftModule ? $module->value : $module;

        return $query->where('module', $value);
    }
}
