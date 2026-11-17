<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Office extends Model
{
    use HasFactory, LogsActivity;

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

    public function departmentHead(): HasOne
    {
        //
    }

    public function divisions(): HasMany
    {
        return $this->hasMany(Division::class, 'OffCodes', 'Codes');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('Office Library')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->Descriptions ?: $this->Codes;

                if ($eventName === 'created') {
                    return "User '{$actor}' added office '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    return "User '{$actor}' updated office '{$subject}'.";
                }

                if ($eventName === 'deleted') {
                    return "User '{$actor}' deleted office '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} office '{$subject}'.";
            });
    }
}
