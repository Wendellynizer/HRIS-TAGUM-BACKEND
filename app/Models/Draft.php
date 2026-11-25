<?php

namespace App\Models;

use App\Enums\DraftModule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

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

    public function scopeOwnedBy(Builder $query, ?int $userId): Builder
    {
        if ($userId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('created_by', $userId);
    }

    public function isOwnedBy(?HrisUser $user): bool
    {
        return $user !== null
            && $this->created_by !== null
            && (int) $this->created_by === (int) $user->id;
    }

    public static function existsForModuleAndUser(DraftModule $module, ?int $userId): Exists
    {
        return Rule::exists(self::class, 'id')
            ->where('module', $module->value)
            ->where(function ($query) use ($userId): void {
                if ($userId === null) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->where('created_by', $userId);
            });
    }
}
