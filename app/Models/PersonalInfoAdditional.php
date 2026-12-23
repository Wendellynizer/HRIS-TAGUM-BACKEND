<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PersonalInfoAdditional extends Model
{
    use LogsActivity;

    protected $table = 'xPersonalAddt';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'ControlNo',
        'EmailAdd',
        'CellphoneNo',
        'SpouseFirstname',
        'SpouseMiddlename',
        'SpouseEmployer',
        'SpouseEmpAddress',
        'SpouseEmpTel',
        'FatherFirstname',
        'FatherMiddlename',
        'MotherFirstname',
        'MotherMiddlename',
        'IP',
        'IPR',
        'PWD',
        'PWDR',
        'SoloP',
        'SoloPR',
        'Rhouse',
        'Rstreet',
        'Rsubdivision',
        'Rbarangay',
        'Rcity',
        'Rprovince',
        'Rregion',
        'Rzip',
        'Pregion',
        'Phouse',
        'Pstreet',
        'Psubdivision',
        'Pbarangay',
        'Pcity',
        'Pprovince',
        'Pzip',
        'local',
        'localdetails',
        'country',
        'countrydetails',
        'datefiled',
        'gender',
        'citizenshipStatus',
        'birthcountry',
        'PhilSysNo',
        'pwd_id',
    ];

    public function personalInfo(): BelongsTo
    {
        return $this->belongsTo(PersonalInfo::class, 'ControlNo', 'ControlNo');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('PDS')
            ->setDescriptionForEvent(function (string $eventName): string {
                $actor = auth()->user()?->getFullName();
                $subject = $this->personalInfo?->getFullName() ?: $this->ControlNo;

                if ($eventName === 'created') {
                    return "User '{$actor}' added additional personal info of '{$subject}'.";
                }

                if ($eventName === 'updated') {
                    $dirtyKeys = array_keys($this->getDirty());
                    $fields = ! empty($dirtyKeys) ? implode(', ', $dirtyKeys) : 'additional details';

                    return "User '{$actor}' updated {$fields} of '{$subject}'.";
                }

                return "User '{$actor}' {$eventName} additional personal info of '{$subject}'.";
            });
    }
}
